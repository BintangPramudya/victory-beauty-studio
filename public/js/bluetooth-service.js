/**
 * Printer service compatible with the native service used by pos-system.
 * Uses Capacitor when available and falls back to Web Bluetooth in the browser.
 */
const BluetoothService = {
    isNative() {
        return this.isPluginAvailable() || !!(window.BTPrinter && window.BTPrinter.isSupported());
    },

    isPluginAvailable() {
        return !!(window.Capacitor && window.Capacitor.Plugins && window.Capacitor.Plugins.BluetoothPrinter);
    },

    isPreferencesAvailable() {
        return !!(window.Capacitor && window.Capacitor.Plugins && window.Capacitor.Plugins.Preferences);
    },

    async listPrinters(options = {}) {
        if (this.isPluginAvailable()) {
            const result = await window.Capacitor.Plugins.BluetoothPrinter.list();
            return result.devices || [];
        }

        if (!window.BTPrinter || !window.BTPrinter.isSupported()) return [];

        let devices = await window.BTPrinter.listDevices();
        if (devices.length === 0 && options.requestDevice) {
            const device = await window.BTPrinter.requestDevice();
            devices = device ? [device] : [];
        }

        return devices.map(device => ({
            name: device.name || 'Unknown Device',
            address: device.id,
        }));
    },

    async getSavedPrinter() {
        if (this.isPreferencesAvailable()) {
            try {
                const result = await window.Capacitor.Plugins.Preferences.get({ key: 'bt_default_printer' });
                return result.value ? JSON.parse(result.value) : null;
            } catch (e) {
                return null;
            }
        }

        try {
            const data = localStorage.getItem('bt_default_printer');
            return data ? JSON.parse(data) : null;
        } catch (e) {
            return null;
        }
    },

    async savePrinter(printer) {
        const data = {
            name: printer.name || 'Unknown Device',
            address: printer.address,
            lastUsed: new Date().toISOString(),
        };

        if (this.isPreferencesAvailable()) {
            try {
                await window.Capacitor.Plugins.Preferences.set({
                    key: 'bt_default_printer',
                    value: JSON.stringify(data),
                });
                return;
            } catch (e) {}
        }

        localStorage.setItem('bt_default_printer', JSON.stringify(data));
    },

    async removeSavedPrinter() {
        if (this.isPreferencesAvailable()) {
            try {
                await window.Capacitor.Plugins.Preferences.remove({ key: 'bt_default_printer' });
                return;
            } catch (e) {}
        }

        localStorage.removeItem('bt_default_printer');
    },

    async connectAndPrint(address, data) {
        if (this.isPluginAvailable()) {
            return window.Capacitor.Plugins.BluetoothPrinter.connectAndPrint({ address, data });
        }
        if (!window.BTPrinter) throw new Error('Bluetooth printer module not available');
        return window.BTPrinter.printRaw(data, address);
    },
};

if (typeof module !== 'undefined' && module.exports) {
    module.exports = BluetoothService;
}

window.BluetoothService = BluetoothService;
