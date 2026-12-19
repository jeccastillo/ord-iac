<?php
echo "\n", json_encode(App\Models\User::where('email', getenv('WALK_EMAIL'))->first()->notifications()->where('type', 'like', '%Published%')->pluck('data')), "\n";
