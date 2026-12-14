<?php

namespace App\Http\Controllers\Presentations;

use App\Http\Controllers\Controller;
use App\Models\Presentation;
use App\Services\Deck\DeckRenderer;
use App\Services\Images\Jpeg;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Своя картинка на слайд: человек загружает файл, мы пережимаем его
 * в JPEG и кладём в папку презентации. В структуру путь кладёт
 * страница вместе с остальным черновиком — так замену можно отменить.
 */
class ImageController extends Controller
{
    public function upload(Request $request, Presentation $presentation): JsonResponse
    {
        $this->authorize('update', $presentation);

        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'slide' => ['required', 'integer', 'min:0', 'max:29'],
        ], [
            'image.required' => 'Выберите картинку.',
            'image.image' => 'Это не картинка: подойдёт JPG, PNG или WebP.',
            'image.mimes' => 'Подойдёт JPG, PNG или WebP.',
            'image.max' => 'Картинка больше 10 МБ — уменьшите её.',
        ]);

        $file = $request->file('image');
        $bytes = $file === null || is_array($file) ? false : file_get_contents($file->getRealPath());

        if ($bytes === false || $bytes === '') {
            return response()->json(['message' => 'Не получилось прочитать картинку.'], 422);
        }

        $path = DeckRenderer::imageDir($presentation).'/'.(int) $request->input('slide').'-'.Str::lower(Str::random(8)).'.jpg';

        Storage::disk(config('deck.disk'))->put($path, Jpeg::compress($bytes));

        return response()->json(['path' => $path]);
    }
}
