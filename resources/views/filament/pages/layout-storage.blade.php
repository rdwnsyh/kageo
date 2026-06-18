<x-filament-panels::page>

@section('content')
<div class="flex flex-col gap-4">
    <!-- Dropdowns -->
    <div class="flex gap-4">
        <div>
            <label for="storage" class="block text-sm font-medium text-gray-700">Storage</label>
            <select id="storage" name="storage" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" onchange="updateLantaiOptions()">
                <option value="">Pilih Storage</option>
                
            </select>
        </div>
        
        <div>
            <label for="lantai" class="block text-sm font-medium text-gray-700">Lantai</label>
            <select id="lantai" name="lantai" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">Pilih Lantai</option>
                
            </select>
        </div>
    </div>

    <!-- Kotak-Kotak untuk No Lemari -->
    <div id="no-lemari-container" class="grid grid-cols-4 gap-4 mt-4">
        
    </div>

    <!-- Kotak-Kotak untuk No Laci -->
    <div id="no-laci-container" class="grid-cols-4 gap-4 mt-4 hidden">
        <!-- Data akan di-load dengan AJAX -->
    </div>

    <!-- Kotak-Kotak untuk No Slot -->
    <div id="no-slot-container" class="grid-cols-4 gap-4 mt-4 hidden">
        <!-- Data akan di-load dengan AJAX -->
    </div>

    <!-- Nama Koleksi -->
    <div id="nama-koleksi-container" class="mt-4 hidden">
        <h3 class="text-lg font-semibold">Nama Koleksi</h3>
        <p id="nama-koleksi" class="text-gray-600"> <!-- Data akan di-load dengan AJAX --> -->
        </p>
    </div>
</div>

<script>
    function updateLantaiOptions() {
        const storageId = document.getElementById('storage').value;

        // Fetch lantai options via AJAX
        fetch(`/api/get-lantai/${storageId}`)
            .then(response => response.json())
            .then(data => {
                const lantaiDropdown = document.getElementById('lantai');
                lantaiDropdown.innerHTML = '<option value="">Pilih Lantai</option>';
                data.forEach(lantai => {
                    lantaiDropdown.innerHTML += `<option value="${lantai.id}">${lantai.name}</option>`;
                });
            });
    }

    function loadNoLaci(lemariId) {
        // Fetch no_laci options via AJAX
        fetch(`/api/get-no-laci/${lemariId}`)
            .then(response => response.json())
            .then(data => {
                const laciContainer = document.getElementById('no-laci-container');
                laciContainer.classList.remove('hidden');
                laciContainer.classList.add('grid');
                laciContainer.innerHTML = '';
                data.forEach(laci => {
                    laciContainer.innerHTML += `<div class="p-4 bg-green-100 rounded-md shadow-md hover:bg-green-200 cursor-pointer" onclick="loadNoSlot(${laci.id})">No Laci: ${laci.no_laci}</div>`;
                });
            });
    }

    function loadNoSlot(laciId) {
        // Fetch no_slot options via AJAX
        fetch(`/api/get-no-slot/${laciId}`)
            .then(response => response.json())
            .then(data => {
                const slotContainer = document.getElementById('no-slot-container');
                slotContainer.classList.remove('hidden');
                slotContainer.classList.add('grid');
                slotContainer.innerHTML = '';
                data.forEach(slot => {
                    slotContainer.innerHTML += `<div class="p-4 bg-yellow-100 rounded-md shadow-md hover:bg-yellow-200 cursor-pointer" onclick="loadNamaKoleksi(${slot.id})">No Slot: ${slot.no_slot}</div>`;
                });
            });
    }

    function loadNamaKoleksi(slotId) {
        // Fetch nama_koleksi via AJAX
        fetch(`/api/get-nama-koleksi/${slotId}`)
            .then(response => response.json())
            .then(data => {
                const koleksiContainer = document.getElementById('nama-koleksi-container');
                koleksiContainer.classList.remove('hidden');
                document.getElementById('nama-koleksi').innerText = data.nama_koleksi;
            });
    }
</script>
@endsection

</x-filament-panels::page>
