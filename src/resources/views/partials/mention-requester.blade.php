<div class="custom-control custom-checkbox mt-2">
    <input type="checkbox" class="custom-control-input requester-mention" id="webhook_requester_{{ $event }}" value="{{ $event }}">
    <label class="custom-control-label" for="webhook_requester_{{ $event }}">{{ trans('blueprint-manager::common.mention_requester') }}</label>
</div>
