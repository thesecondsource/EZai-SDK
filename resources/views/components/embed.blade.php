{{-- No sandbox attribute: the channel page opens a window to sign in to Facebook or WhatsApp. --}}
<iframe src="{{ $src }}" title="{{ $frameTitle }}" allow="clipboard-write" {{ $attributes->merge(['style' => "display:block;width:100%;height:{$height};border:0"]) }}></iframe>
@if ($refresh)
<script>
(function () {
    // The page inside keeps its sign-in alive for 12 hours. When it ends (or the computer slept too long) it says so, and gets a new one here.
    var frame = document.currentScript.previousElementSibling, last = 0;
    window.addEventListener('message', function (e) {
        if (e.source !== frame.contentWindow || !e.data || e.data.type !== 'ezai:session-ended' || Date.now() - last < 60000) return;
        last = Date.now();
        fetch(@json($refresh), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (d) { if (d[@json($page)]) frame.src = d[@json($page)]; })
            .catch(function (err) { console.error('EZ AI: the inbox sign-in could not be renewed.', err); });
    });
})();
</script>
@endif
