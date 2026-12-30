<?php
declare(strict_types=1);

/**
 * HOMEFIX - Dalja nga llogaria: fshin token-at remember-me, shkatërron sesionin dhe ridrejton.
 */
require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::logout();
flash('success', 'Keni dalë me sukses nga llogaria. Mirupafshim së shpejti!');
redirect('index.php');
