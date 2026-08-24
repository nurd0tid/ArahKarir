@props(['bag'])

@if ($bag->any())
    <script id="server-field-errors" type="application/json">{!! json_encode($bag->getMessages(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
