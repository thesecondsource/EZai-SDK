{{-- EZ AI support chat for the signed-in user. The token only lets this browser use this user's own conversation. --}}
<script src="{{ $session->widgetScriptUrl() }}" data-session="{{ $session->token }}" async></script>
