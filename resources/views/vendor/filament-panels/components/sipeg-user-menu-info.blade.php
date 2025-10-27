{{-- filepath: d:\laragon\www\kageo\resources\views\vendor\filament-panels\components\sipeg-user-menu-info.blade.php --}}

@if($sipegData)
{{-- SIPEG Info Section --}}
<div class="fi-dropdown-list-item">
  <div class="px-3 py-2 bg-gray-50 dark:bg-white/5 rounded-lg">
    <div class="space-y-2">
      {{-- ✅ User Role dengan Badge Style --}}
      <div class="flex items-center justify-between gap-3">
        <span class="text-xs text-gray-600 dark:text-gray-400 font-medium">Role</span>
        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300">
          {{ $userRole ?? 'User' }}
        </span>
      </div>

      {{-- Kode Org --}}
      <div class="flex items-center justify-between gap-3">
        <span class="text-xs text-gray-600 dark:text-gray-400 font-medium">Kode Org</span>
        <span class="text-xs text-gray-900 dark:text-white font-semibold">{{ $sipegData['kode_org'] }}</span>
      </div>

      {{-- Jabatan --}}
      <div class="flex items-start justify-between gap-3">
        <span class="text-xs text-gray-600 dark:text-gray-400 font-medium flex-shrink-0">Jabatan</span>
        <span class="text-xs text-gray-900 dark:text-white font-semibold text-right leading-tight">
          {{ $sipegData['jabatan'] }}
        </span>
      </div>

      {{-- ES4 --}}
      <div class="flex items-center justify-between gap-3">
        <span class="text-xs text-gray-600 dark:text-gray-400 font-medium">Eselon 4</span>
        <span class="text-xs text-gray-900 dark:text-white font-semibold">{{ $sipegData['es_4'] }}</span>
      </div>
    </div>
  </div>
</div>

{{-- Divider --}}
<div class="fi-dropdown-list-item">
  <hr class="border-gray-200 dark:border-white/10 -mx-1" />
</div>
@endif