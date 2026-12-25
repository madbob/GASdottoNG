<x-ls::card header="user.push_notifications.title" classes="push-notifications-status">
    <div class="loading text-center">
        <div class="spinner-border" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
    <div class="unsupported" hidden>
        <div class="alert alert-danger">
            {{ __('texts.user.push_notifications.help.unsupported') }}
        </div>
    </div>
    <div class="denied" hidden>
        <div class="alert alert-danger">
            {{ __('texts.user.push_notifications.help.denied') }}
        </div>
    </div>
    <div class="disabled" hidden>
        <div class="alert alert-info mb-2">
            {{ __('texts.user.push_notifications.help.enable') }}
        </div>

        <a href="#" class="btn btn-success">{{ __('texts.generic.action.enable') }}</a>
    </div>
    <div class="enabled" hidden>
        <a href="#" class="btn btn-danger">{{ __('texts.generic.action.disable') }}</a>
    </div>
</x-ls::card>
