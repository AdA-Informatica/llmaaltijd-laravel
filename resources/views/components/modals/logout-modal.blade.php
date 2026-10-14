<x-bladewind::modal name="logout-confirmation" size="small" show_action_buttons="false" show_close_icon="true">

    <div class="mb-4 -mt-3">
        <h3 class="text-xl font-bold text-slate-900">Uitloggen?</h3>
        <p class="text-slate-500">Je wordt uitgelogd van dit apparaat.</p>
    </div>

    <div class="flex flex-col mt-3 gap-3 sm:flex-row">
        <button type="button" onclick="hideModal('logout-confirmation')" class="rounded-xl border flex-1 border-slate-300 px-2 py-2 font-medium text-slate-700 transition-colors hover:bg-slate-50">
            Annuleren
        </button>

        <form action="{{ route('logout') }}" method="post" class="flex-1">
            @csrf

            <button type="submit" class="rounded-xl w-full bg-[#4f39f6] px-4 py-2 font-medium text-white transition-colors hover:bg-[#402bd8]">
                Uitloggen
            </button>
        </form>
    </div>

</x-bladewind::modal>
