<div {{ $attributes->merge(['class' => 'js-table-wrap']) }}>
    <table class="js-table">
        @if (isset($head))
            <thead>
                {{ $head }}
            </thead>
        @endif
        <tbody>
            {{ $slot }}
        </tbody>
        @if (isset($foot))
            <tfoot>
                {{ $foot }}
            </tfoot>
        @endif
    </table>
</div>
