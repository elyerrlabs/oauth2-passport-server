<script nonce="{{ $nonce }}">
    document.addEventListener("DOMContentLoaded", function() {

        @if (session('status'))
            $notify.open({
                type: 'warning',
                message: "{{ __(session('status')) }}"
            });
        @endif

        @if (session('success'))
            $notify.success("{{ __(session('success')) }}");
        @endif

        @if (session('error'))
            $notify.error("{{ __(session('error')) }}");
        @endif
    });
</script>
