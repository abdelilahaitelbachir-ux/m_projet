<?php
require_once __DIR__.'/env.php';
// Never hard-code API secrets here. Set AVIATIONSTACK_KEY in the local .env file.
if(!defined('AVIATIONSTACK_KEY'))define('AVIATIONSTACK_KEY',(string)env_value('AVIATIONSTACK_KEY',''));
if(!defined('AVIATIONSTACK_CACHE_TTL'))define('AVIATIONSTACK_CACHE_TTL',21600);
