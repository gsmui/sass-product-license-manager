<x-app-layout>
    <div class="flex items-center justify-center min-h-screen">
        <div class="w-full max-w-2xl">
            @livewire('user.license-manager', ['licenseId' => $id])
        </div>
    </div>
</x-app-layout>
