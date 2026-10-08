<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desk;
use App\Models\MapItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Editor denah: geser meja & objek ruangan, lalu simpan. */
class LayoutController extends Controller
{
    public function edit()
    {
        return view('admin.layout', [
            'zones' => MapItem::zones(),
            'types' => MapItem::TYPES,
            'desks' => Desk::where('is_active', true)->orderBy('code')
                ->get(['id', 'code', 'name', 'zone', 'pos_x', 'pos_y', 'width', 'height']),
            'items' => MapItem::orderBy('id')->get(['zone', 'type', 'label', 'x', 'y', 'w', 'h']),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'desks'        => 'present|array|max:500',
            'desks.*.id'   => 'required|integer|exists:desks,id',
            'desks.*.x'    => 'nullable|integer|between:0,3000',
            'desks.*.y'    => 'nullable|integer|between:0,3000',
            'desks.*.w'    => 'nullable|integer|between:10,3000',
            'desks.*.h'    => 'nullable|integer|between:10,3000',
            'items'        => 'present|array|max:500',
            'items.*.zone' => ['required', Rule::in(config('library.zones'))],
            'items.*.type' => ['required', Rule::in(array_keys(MapItem::TYPES))],
            'items.*.label' => 'nullable|string|max:40',
            'items.*.x'    => 'required|integer|between:0,3000',
            'items.*.y'    => 'required|integer|between:0,3000',
            'items.*.w'    => 'required|integer|between:4,3000',
            'items.*.h'    => 'required|integer|between:4,3000',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['desks'] as $d) {
                $placed = isset($d['x'], $d['y'], $d['w'], $d['h']);

                Desk::whereKey($d['id'])->update([
                    'pos_x'  => $placed ? $d['x'] : null,
                    'pos_y'  => $placed ? $d['y'] : null,
                    'width'  => $placed ? $d['w'] : null,
                    'height' => $placed ? $d['h'] : null,
                ]);
            }

            MapItem::query()->delete();
            foreach ($data['items'] as $i) {
                MapItem::create([
                    'zone' => $i['zone'], 'type' => $i['type'], 'label' => $i['label'] ?? null,
                    'x' => $i['x'], 'y' => $i['y'], 'w' => $i['w'], 'h' => $i['h'],
                ]);
            }
        });

        return response()->json(['ok' => true, 'message' => 'Denah tersimpan.']);
    }
}
