// Search + filter otomatis untuk setiap tabel
document.querySelectorAll('#data-transaksi table, #manajemen-barang table, #pemantauan-laporan table, #riwayat-peminjaman table').forEach(function (tabel) {
    const judul = Array.from(tabel.querySelectorAll('thead th'), th => th.textContent.trim());
    const baris = Array.from(tabel.querySelectorAll('tbody tr')).filter(tr => !tr.querySelector('td[colspan]'));

    const teks = function (td) {
        if (!td) return '';
        const salin = td.cloneNode(true);
        salin.querySelectorAll('select, textarea, button, input').forEach(el => el.remove());
        return salin.textContent.trim().replace(/\s+/g, ' ');
    };

    const bar = document.createElement('div');
    bar.className = 'filter-bar';

    const cari = document.createElement('input');
    cari.type = 'search';
    cari.placeholder = 'Cari...';
    bar.appendChild(cari);

    const pilihan = [];
    judul.forEach(function (nama, i) {
        if (
            /^(nama )?barang$/i.test(nama) &&
            !tabel.closest('#manajemen-barang')
        ) return;

        if (!/status|kategori|kondisi|jurusan|^(nama )?barang$/i.test(nama)) return;
        const nilai = [...new Set(baris.map(tr => teks(tr.cells[i])).filter(Boolean))].sort();
        const select = document.createElement('select');
        select.add(new Option('Semua ' + nama, ''));
        nilai.forEach(v => select.add(new Option(v, v)));
        bar.appendChild(select);
        pilihan.push({ select: select, kolom: i });
    });

    let tanggal = null;
    if (judul.some(j => /tanggal|waktu/i.test(j))) {
        tanggal = document.createElement('input');
        tanggal.type = 'date';
        tanggal.title = 'Filter tanggal';
        bar.appendChild(tanggal);
    }

    const reset = document.createElement('button');
    reset.type = 'button';
    reset.className = 'btn-blue';
    reset.textContent = 'Reset';
    bar.appendChild(reset);

    const kosong = document.createElement('p');
    kosong.textContent = 'Data tidak ditemukan.';
    kosong.hidden = true;

    // Tanggal di tabel bisa ditulis 2026-12-16, 16-12-2026, atau 16 Dec 2026
    function formatTanggal(iso) {
        const [t, b, h] = iso.split('-');
        const en = 'Jan Feb Mar Apr May Jun Jul Aug Sep Oct Nov Dec'.split(' ');
        const id = 'Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des'.split(' ');
        return [iso, h + '-' + b + '-' + t, h + '/' + b + '/' + t,
            h + ' ' + en[b - 1] + ' ' + t, h + ' ' + id[b - 1] + ' ' + t];
    }

    function saring() {
        const kata = cari.value.trim().toLowerCase();
        let tampil = 0;
        baris.forEach(function (tr) {
            const isi = Array.from(tr.cells, teks).join(' ');
            const cocok = isi.toLowerCase().includes(kata)
                && pilihan.every(p => !p.select.value || teks(tr.cells[p.kolom]) === p.select.value)
                && (!tanggal || !tanggal.value || formatTanggal(tanggal.value).some(f => isi.includes(f)));
            tr.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });
        kosong.hidden = tampil > 0 || baris.length === 0;
    }

    bar.addEventListener('input', saring);
    reset.addEventListener('click', function () {
        bar.querySelectorAll('input, select').forEach(el => el.value = '');
        saring();
    });

    tabel.before(bar);
    tabel.after(kosong);
});
