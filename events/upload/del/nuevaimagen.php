<?php
http_response_code(410);
exit;
?>
<script type="text/javascript" src="/engine/plugins/zboard/upload/js/nuevaimagen.js"></script>

<form>
<input id="file_upload" type="file" name="file_upload" />
<input type="button" value="Загрузить" onclick="javascript:startUpload('file_upload', document.getElementById('txtdes'))"/>
</form>