import 'preline';

document.addEventListener('livewire:navigated', () => {
    window.HSStaticMethods.autoInit();
})

// Beri nilai pada header penanda Livewire supaya tidak dibuang proxy/WAF yang
// menghapus header ber-nilai kosong. Server hanya cek keberadaan header ini.
document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ options }) => {
        options.headers['X-Livewire'] = '1';
    });
});