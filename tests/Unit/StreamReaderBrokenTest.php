<?php

use App\Services\Claude\StreamReader;

test('знак «�» от шлюза, разрезавшего букву, из ответа убирается', function () {
    expect(StreamReader::withoutBroken("не менял\u{FFFD}\u{FFFD}."))->toBe('не менял.')
        ->and(StreamReader::withoutBroken('{"reply":"менял\\ufffd."}'))->toBe('{"reply":"менял."}');
});
