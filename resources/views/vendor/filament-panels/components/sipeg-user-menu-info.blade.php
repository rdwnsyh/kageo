{{-- filepath: d:\laragon\www\kageo\resources\views\filament\components\sipeg-user-info.blade.php --}}

@if($sipegData)
<div class="fi-dropdown-list-item px-3 py-2.5 -mx-1 border-b border-gray-200 dark:border-white/5 mb-1">
  <div class="space-y-1.5">
    {{-- Kode Org --}}
    <div class="flex items-center justify-between text-xs">
      <span class="text-gray-600 dark:text-gray-400 font-medium">Kode Org</span>
      <span class="text-gray-900 dark:text-white font-semibold">{{ $sipegData['kode_org'] }}</span>
    </div>

    {{-- Jabatan --}}
    <div class="flex items-start justify-between text-xs gap-2">
      <span class="text-gray-600 dark:text-gray-400 font-medium flex-shrink-0">Jabatan</span>
      <span class="text-gray-900 dark:text-white font-semibold text-right">{{ $sipegData['jabatan'] }}</span>
    </div>

    {{-- ES4 --}}
    <div class="flex items-center justify-between text-xs">
      <span class="text-gray-600 dark:text-gray-400 font-medium">Eselon 4</span>
      <span class="text-gray-900 dark:text-white font-semibold">{{ $sipegData['es_4'] }}</span>
    </div>
  </div>
</div>
@endif