<x-bladewind::modal name="logout-confirmation" size="small" show_action_buttons="false" show_close_icon="true">
    <div class="-mt-3 mb-4">
        <h3 class="text-xl font-bold text-slate-900">{{ __('ui.account.logout_confirm') }}</h3>
        <p class="mt-1 text-slate-600">{{ __('ui.account.logout_description') }}</p>
    </div>

    <form action="{{ route('logout') }}" method="post" class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        @csrf
        <x-button variant="secondary" onclick="hideModal('logout-confirmation')">{{ __('ui.common.cancel') }}</x-button>
        <x-button submit variant="danger" icon="arrow-right-start-on-rectangle">{{ __('ui.account.logout') }}</x-button>
    </form>
</x-bladewind::modal>
