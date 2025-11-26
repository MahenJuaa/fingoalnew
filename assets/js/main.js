// assets/js/main.js

document.addEventListener('DOMContentLoaded', function() {
    
    // 1. Event Listener Global untuk Link Navigasi
    document.addEventListener('click', function(e) {
        // Cari elemen <a> terdekat dari yang diklik (handle icon di dalam link)
        const link = e.target.closest('a');

        // Cek validitas link
        if (link && link.href) {
            // Abaikan jika:
            // - Link membuka tab baru (target="_blank")
            // - Link adalah anchor di halaman yang sama (#)
            // - Link adalah fungsi javascript
            // - Link download
            if (
                link.target === '_blank' || 
                link.href.includes('#') || 
                link.href.startsWith('javascript:') ||
                link.hasAttribute('download')
            ) {
                return;
            }

            // Cek apakah link internal (satu domain)
            if (link.hostname === window.location.hostname) {
                e.preventDefault(); // TAHAN perpindahan halaman langsung

                // Tambahkan class animasi keluar ke body
                document.body.classList.add('page-out');

                // Tunggu 400ms (sesuai durasi animasi CSS), baru pindah
                setTimeout(function() {
                    window.location.href = link.href;
                }, 400);
            }
        }
    });

    // 2. Handler Konfirmasi (Fitur Delete yang sudah ada sebelumnya)
    document.addEventListener('click', function (e) {
        if (e.target.matches('[data-confirm]')) {
            const message = e.target.getAttribute('data-confirm') || 'Yakin?';
            // Gunakan preventDefault sementara biar animasi gak tabrakan sama confirm dialog
            // Tapi untuk confirm standar browser, ini akan mem-pause eksekusi JS
            if (!confirm(message)) {
                e.preventDefault();
                e.stopImmediatePropagation(); // Hentikan event page-out juga jika cancel
            }
        }
    });

});