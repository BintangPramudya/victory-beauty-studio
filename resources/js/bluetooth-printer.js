/**
 * Bluetooth Thermal Printer (ESC/POS) via Web Bluetooth API.
 * Works in Chrome/Edge (desktop & Android). Requires a secure context (HTTPS or localhost).
 * Exposes window.BTPrinter.
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'bt_printer_name';
    const CHUNK_DELAY = 25;
    const CHUNK_SIZE = 120;

    let gattCharacteristic = null;
    let gattServer = null;
    let bluetoothDevice = null;

    const delay = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    const padEnd = (str, len) => String(str).padEnd(len);
    const padStart = (str, len) => String(str).padStart(len);
    const truncate = (str, len) => (String(str).length > len ? String(str).slice(0, Math.max(0, len - 1)) + '~' : String(str));

    function formatRupiah(num) {
        const n = Number(num) || 0;
        return 'Rp' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function wrapText(text, width) {
        const words = String(text).split(' ');
        const lines = [];
        let current = '';
        for (const word of words) {
            const candidate = (current ? current + ' ' : '') + word;
            if (candidate.length <= width) {
                current = candidate;
            } else {
                if (current) lines.push(current);
                current = word;
            }
            while (current.length > width) {
                lines.push(current.slice(0, width));
                current = current.slice(width);
            }
        }
        if (current) lines.push(current);
        return lines.length ? lines : [''];
    }

    function twoCol(left, right, width) {
        const rightStr = String(right);
        const leftWidth = Math.max(0, width - rightStr.length - 1);
        return padEnd(truncate(left, leftWidth), leftWidth) + ' ' + rightStr;
    }

    function encodeUtf8(text) {
        return new TextEncoder().encode(text);
    }

    function buildLines(data, width) {
        const lines = [];
        const add = (text, opts) => lines.push(Object.assign({ text: String(text) }, opts));

        add(data.clinicName ? data.clinicName.toUpperCase() : 'KLINIK KECANTIKAN', { center: true, bold: true });
        if (data.clinicHeader) add(data.clinicHeader, { center: true });
        if (data.clinicAddress) add(data.clinicAddress, { center: true });
        if (data.clinicPhone) add('Telp: ' + data.clinicPhone, { center: true });
        add('='.repeat(width), { bold: true });
        add('STRUK PEMBELIAN', { center: true, bold: true });
        add('='.repeat(width), { bold: true });

        add(twoCol('No. Invoice', data.invoice, width));
        add(twoCol('Tanggal', data.date, width));
        add(twoCol('Kasir', data.cashier, width));
        add(twoCol('Pelanggan', data.customer || 'Walk-in', width));
        if (data.noReg) add(twoCol('No. Reg', data.noReg, width));
        add(twoCol('Metode', data.method, width));
        add('-'.repeat(width));

        (data.items || []).forEach((item) => {
            const itemLabel = (item.type === 'package' ? '[PAKET] ' : '') + item.name;
            const itemSubtotal = item.subtotal != null ? item.subtotal : item.price * item.qty;
            const nameLines = wrapText(itemLabel, width - 9);
            add(twoCol(nameLines[0], formatRupiah(itemSubtotal), width));
            for (let i = 1; i < nameLines.length; i++) add(nameLines[i]);

            let detail = item.qty + ' x ' + formatRupiah(item.price);
            if (item.discount > 0) detail += ' | Diskon: -' + formatRupiah(item.discount);
            if (item.discountPercent) detail += ' [' + item.discountPercent + '%]';
            add(detail);
            if (item.type === 'manual') add('* Item Manual');
            if (item.therapist) add('Terapis: ' + item.therapist);
            if (item.note) add('Note: ' + item.note);
        });

        add('-'.repeat(width));
        add(twoCol('Subtotal', formatRupiah(data.subtotal), width));
        if (data.discount > 0) add(twoCol('Diskon', '-' + formatRupiah(data.discount), width));
        if (data.taxRate > 0) add(twoCol(data.taxLabel + ' (' + data.taxRate + '%)', formatRupiah(data.tax), width));
        add('', {});
        add(twoCol('TOTAL', formatRupiah(data.total), width), { bold: true, double: true });
        add('', {});

        if (data.dp > 0) {
            add(twoCol('DP Dibayar', formatRupiah(data.dp), width));
            add(twoCol('Sisa Bayar', formatRupiah(data.remaining), width), { bold: true });
        }
        add(twoCol(data.method, formatRupiah(data.paid), width));
        if (data.change > 0) add(twoCol('Kembalian', formatRupiah(data.change), width));
        if (data.status === 'belum_lunas') {
            add('', {});
            add('*** BELUM LUNAS ***', { center: true, bold: true });
        }

        add('-'.repeat(width));
        add('TERIMA KASIH', { center: true, bold: true });
        if (data.clinicFooter) add(data.clinicFooter, { center: true });

        return lines;
    }

    function renderLine(line) {
        let out = '';
        if (line.bold) out += '\x1bE\x01';
        if (line.double) out += '\x1d!\x11';
        if (line.center) out += '\x1ba\x01';
        out += line.text;
        if (line.center) out += '\x1ba\x00';
        if (line.double) out += '\x1d!\x00';
        if (line.bold) out += '\x1bE\x00';
        return out;
    }

    function isSupported() {
        return typeof navigator !== 'undefined' && 'bluetooth' in navigator;
    }

    async function connect(deviceOverride = null) {
        if (!isSupported()) {
            throw new Error('not_supported');
        }
        if (gattServer && gattServer.connected && gattCharacteristic) {
            if (!deviceOverride || bluetoothDevice === deviceOverride) {
                return gattCharacteristic;
            }
            disconnect();
        }

        let device = deviceOverride;
        if (!device) {
            const saved = (function () {
                try {
                    const data = localStorage.getItem('bt_default_printer');
                    if (data) return JSON.parse(data);
                    const legacyName = localStorage.getItem(STORAGE_KEY);
                    return legacyName ? { name: legacyName } : null;
                } catch (e) {
                    return null;
                }
            })();

            if (saved) {
                const devices = await listDevices();
                device = devices.find(d => d.id === saved.address || d.name === saved.name) || null;
            }
        }
        device = device || await requestDevice();
        bluetoothDevice = device;
        device.addEventListener('gattserverdisconnected', onDisconnected);

        const server = await device.gatt.connect();
        const services = await server.getPrimaryServices();

        for (const service of services) {
            let characteristics = [];
            try {
                characteristics = await service.getCharacteristics();
            } catch (e) {
                continue;
            }
            for (const characteristic of characteristics) {
                const props = characteristic.properties;
                if (props.write || props.writeWithoutResponse) {
                    gattServer = server;
                    gattCharacteristic = characteristic;
                    if (device.name) {
                        try { localStorage.setItem(STORAGE_KEY, device.name); } catch (e) {}
                    }
                    return gattCharacteristic;
                }
            }
        }

        throw new Error('no_write_char');
    }

    async function requestDevice() {
        if (!isSupported()) {
            throw new Error('not_supported');
        }
        return navigator.bluetooth.requestDevice({ acceptAllDevices: true });
    }

    async function listDevices() {
        if (!isSupported() || !navigator.bluetooth.getDevices) return [];
        return navigator.bluetooth.getDevices();
    }

    function onDisconnected() {
        gattServer = null;
        gattCharacteristic = null;
        bluetoothDevice = null;
    }

    async function reconnect() {
        if (!isSupported()) throw new Error('not_supported');
        if (gattServer && gattServer.connected && gattCharacteristic) return gattCharacteristic;

        const savedName = (function () { try { return localStorage.getItem(STORAGE_KEY); } catch (e) { return null; } })();
        if (!savedName) throw new Error('no_saved_printer');

        if (navigator.bluetooth.getDevices) {
            const devices = await navigator.bluetooth.getDevices();
            const saved = devices.find(d => d.name === savedName);
            if (saved && saved.gatt) {
                bluetoothDevice = saved;
                saved.addEventListener('gattserverdisconnected', onDisconnected);
                const server = await saved.gatt.connect();
                const services = await server.getPrimaryServices();
                for (const service of services) {
                    let characteristics = [];
                    try { characteristics = await service.getCharacteristics(); } catch (e) { continue; }
                    for (const characteristic of characteristics) {
                        const props = characteristic.properties;
                        if (props.write || props.writeWithoutResponse) {
                            gattServer = server;
                            gattCharacteristic = characteristic;
                            return gattCharacteristic;
                        }
                    }
                }
                throw new Error('no_write_char');
            }
        }

        throw new Error('device_not_found');
    }

    async function writeChunk(characteristic, bytes) {
        for (let i = 0; i < bytes.length; i += CHUNK_SIZE) {
            const chunk = bytes.slice(i, i + CHUNK_SIZE);
            if (characteristic.writeValueWithoutResponse) {
                await characteristic.writeValueWithoutResponse(chunk);
            } else {
                await characteristic.writeValueWithResponse(chunk);
            }
            await delay(CHUNK_DELAY);
        }
    }

    async function print(data, options = {}) {
        if (!isSupported()) {
            throw new Error('not_supported');
        }

        let device = null;
        if (options.savedOnly) {
            if (gattServer && gattServer.connected && gattCharacteristic && bluetoothDevice) {
                device = bluetoothDevice;
            }

            let saved = null;
            try {
                const savedData = localStorage.getItem('bt_default_printer');
                saved = savedData ? JSON.parse(savedData) : null;
                if (!saved) {
                    const legacyName = localStorage.getItem(STORAGE_KEY);
                    saved = legacyName ? { name: legacyName } : null;
                }
            } catch (e) {}

            if (!device && saved) {
                const devices = await listDevices();
                device = devices.find(d => d.id === saved.address || d.name === saved.name) || null;
            }
            if (!device) throw new Error('device_not_found');
        }

        const characteristic = await connect(device);
        const width = data.width === 58 ? 32 : 48;
        const lines = buildLines(data, width);

        const init = encodeUtf8('\x1b@');
        const feed = encodeUtf8('\x1bd\x03');
        const cut = encodeUtf8('\x1dV\x42');

        await writeChunk(characteristic, init);
        for (const line of lines) {
            await writeChunk(characteristic, encodeUtf8(renderLine(line) + '\n'));
        }
        await writeChunk(characteristic, feed);
        await writeChunk(characteristic, cut);
    }

    async function printRaw(text, deviceId = null) {
        if (!isSupported()) {
            throw new Error('not_supported');
        }

        let device = null;
        if (deviceId) {
            const devices = await listDevices();
            device = devices.find(d => d.id === deviceId || d.name === deviceId) || null;
        }

        const characteristic = await connect(device);
        await writeChunk(characteristic, encodeUtf8(String(text)));
    }

    function status() {
        return {
            supported: isSupported(),
            connected: !!(gattServer && gattServer.connected),
            name: bluetoothDevice && bluetoothDevice.name
                ? bluetoothDevice.name
                : (function () { try { return localStorage.getItem(STORAGE_KEY); } catch (e) { return null; } })()
        };
    }

    function disconnect() {
        if (gattServer && gattServer.connected) {
            try { gattServer.disconnect(); } catch (e) {}
        }
        gattServer = null;
        gattCharacteristic = null;
        bluetoothDevice = null;
    }

    window.BTPrinter = {
        isSupported: isSupported,
        requestDevice: requestDevice,
        listDevices: listDevices,
        connect: connect,
        reconnect: reconnect,
        print: print,
        printRaw: printRaw,
        status: status,
        disconnect: disconnect
    };
})();
