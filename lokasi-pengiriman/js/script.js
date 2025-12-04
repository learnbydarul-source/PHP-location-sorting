// Fungsi untuk edit data
function editData(id) {
    if (confirm('Apakah Anda ingin mengedit data ini?')) {
        // Dalam implementasi real, ini akan membuka form edit
        // Untuk sekarang kita tampilkan alert
        alert('Fitur edit data dengan ID: ' + id + '\nFitur ini masih dalam pengembangan.');
        
        // Contoh implementasi AJAX untuk edit
        /*
        fetch('edit.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                // Isi form dengan data yang ada
                document.getElementById('no_resi').value = data.no_resi;
                document.getElementById('lokasi').value = data.lokasi;
                document.getElementById('gudang').value = data.gudang;
                
                // Ubah tombol submit untuk update
                document.querySelector('.btn-submit').innerHTML = '<i class="fas fa-save"></i> Update Data';
                document.querySelector('.btn-submit').name = 'update';
                document.querySelector('input[name="id"]').value = id;
            });
        */
    }
}

// Fungsi untuk delete data
function deleteData(id) {
    if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
        // Kirim request delete ke server
        fetch('delete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Data berhasil dihapus!');
                location.reload();
            } else {
                alert('Gagal menghapus data: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat menghapus data');
        });
    }
}

// Auto-generate ID Penerima berdasarkan lokasi dan tahun
document.getElementById('lokasi').addEventListener('change', function() {
    const lokasi = this.value;
    const tahun = new Date().getFullYear();
    
    // Mapping lokasi ke kode
    const kodeLokasi = {
        'Bandung': 'BDG',
        'Medan': 'MDN',
        'Semarang': 'SMG',
        'Jakarta': 'JKT',
        'Surabaya': 'SBY',
        'Bali': 'BLI'
    };
    
    if (kodeLokasi[lokasi]) {
        // Format: Resi2025JI2501
        const noResiInput = document.getElementById('no_resi');
        if (!noResiInput.value) {
            noResiInput.value = `Resi${tahun}${kodeLokasi[lokasi]}0001`;
        }
    }
});

// Auto-set gudang berdasarkan lokasi
document.getElementById('lokasi').addEventListener('change', function() {
    const lokasi = this.value;
    const gudangSelect = document.getElementById('gudang');
    
    // Mapping lokasi ke gudang default
    const gudangMapping = {
        'Bandung': 'Gudang A',
        'Medan': 'Gudang F',
        'Semarang': 'Gudang G',
        'Jakarta': 'Gudang B',
        'Surabaya': 'Gudang C',
        'Bali': 'Gudang E'
    };
    
    if (gudangMapping[lokasi]) {
        gudangSelect.value = gudangMapping[lokasi];
    }
});

// Validasi form sebelum submit
document.querySelector('.add-form').addEventListener('submit', function(e) {
    const noResi = document.getElementById('no_resi').value;
    const lokasi = document.getElementById('lokasi').value;
    const gudang = document.getElementById('gudang').value;
    
    if (!noResi || !lokasi || !gudang) {
        e.preventDefault();
        alert('Harap lengkapi semua field!');
        return false;
    }
    
    // Validasi format No Resi
    const resiPattern = /^Resi\d{4}[A-Z]{2,3}\d{4,5}$/;
    if (!resiPattern.test(noResi)) {
        e.preventDefault();
        alert('Format No Resi tidak valid!\nContoh: Resi2025JI20001');
        return false;
    }
    
    return true;
});

// Update waktu secara real-time
function updateTime() {
    const now = new Date();
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
    };
    
    const dateStr = now.toLocaleDateString('id-ID', options);
    const dateElement = document.querySelector('.date-time p');
    
    if (dateElement) {
        dateElement.textContent = dateStr;
    }
}

// Update waktu setiap detik
setInterval(updateTime, 1000);
updateTime(); // Panggil pertama kali