<?php
// Hapja lokale e http://localhost/HomeFix/ -> faqet reale janë te public/ (e njëjta dosje që shërben Silly).
header('Location: public/', true, 302);
exit;
