<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Perimetro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerimetroController extends Controller
{
    /**
     * Listar perímetros
     */
    public function index(): JsonResponse
    {
        return response()->json(
            Perimetro::orderBy('nombre')->get()
        );
    }

    /**
     * Crear perímetro manual
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([

            'nombre'
                => 'required|string|max:100',

            'tipo_perimetro'
                => 'required|in:circulo,poligono',

            'latitud_centro'
                => 'nullable|numeric|between:-90,90',

            'longitud_centro'
                => 'nullable|numeric|between:-180,180',

            'radio_metros'
                => 'nullable|integer|min:10|max:5000',

            'poligono_coordenadas'
                => 'nullable|array|min:3',

            'altitud_centro'
                => 'nullable|numeric',

            'usar_3d'
                => 'nullable|boolean',

            'descripcion'
                => 'nullable|string|max:500',

            'institucion'
                => 'nullable|string|max:100',
        ]);

        // ─────────────────────────────────────────────
        // Validar polígono
        // ─────────────────────────────────────────────

        if (
            $data['tipo_perimetro'] === 'poligono' &&
            empty($data['poligono_coordenadas'])
        ) {

            return response()->json([
                'error' => 'El polígono requiere coordenadas'
            ], 422);
        }

        // ─────────────────────────────────────────────
        // Centroide simple
        // ─────────────────────────────────────────────

        if (
            $data['tipo_perimetro'] === 'poligono'
        ) {

            $coords = $data['poligono_coordenadas'];

            $data['latitud_centro'] =
                array_sum(array_column($coords, 1))
                / count($coords);

            $data['longitud_centro'] =
                array_sum(array_column($coords, 0))
                / count($coords);

            $data['radio_metros'] =
                $data['radio_metros'] ?? 100;
        }

        // ─────────────────────────────────────────────
        // Crear perímetro
        // ─────────────────────────────────────────────

        $perimetro = Perimetro::create([

            'nombre'
                => $data['nombre'],

            'tipo_perimetro'
                => $data['tipo_perimetro'],

            'latitud_centro'
                => $data['latitud_centro'] ?? null,

            'longitud_centro'
                => $data['longitud_centro'] ?? null,

            'radio_metros'
                => $data['radio_metros'] ?? 100,

            'poligono_coordenadas'
                => $data['poligono_coordenadas'] ?? null,

            'altitud_centro'
                => $data['altitud_centro'] ?? null,

            'usar_3d'
                => $data['usar_3d'] ?? false,

            'descripcion'
                => $data['descripcion'] ?? null,

            'institucion'
                => $data['institucion'] ?? null,

            'activo'
                => true,
        ]);

        // ─────────────────────────────────────────────
        // Crear geometría PostGIS
        // ─────────────────────────────────────────────

        if (
            $data['tipo_perimetro'] === 'poligono'
        ) {

            $coords = $data['poligono_coordenadas'];

            // Cerrar polígono
            if ($coords[0] !== end($coords)) {
                $coords[] = $coords[0];
            }

            $points = collect($coords)
                ->map(fn ($p) => "{$p[0]} {$p[1]}")
                ->implode(',');

            $wkt = "POLYGON(($points))";

            DB::statement("
                UPDATE perimetros
                SET geocerca =
                    ST_GeomFromText(?, 4326)
                WHERE id = ?
            ", [
                $wkt,
                $perimetro->id
            ]);
        }

        return response()->json([

            'message'
                => 'Perímetro creado correctamente',

            'perimetro'
                => $perimetro->fresh(),
        ], 201);
    }

    /**
     * Mostrar perímetro
     */
    public function show(int $id): JsonResponse
    {
        return response()->json(
            Perimetro::findOrFail($id)
        );
    }

    /**
     * Actualizar perímetro
     */
    public function update(
        Request $request,
        int $id
    ): JsonResponse {

        $perimetro = Perimetro::findOrFail($id);

        $data = $request->validate([

            'nombre'
                => 'sometimes|string|max:100',

            'tipo_perimetro'
                => 'sometimes|in:circulo,poligono',

            'latitud_centro'
                => 'sometimes|numeric|between:-90,90',

            'longitud_centro'
                => 'sometimes|numeric|between:-180,180',

            'radio_metros'
                => 'sometimes|integer|min:10|max:5000',

            'poligono_coordenadas'
                => 'sometimes|array|min:3',

            'altitud_centro'
                => 'sometimes|nullable|numeric',

            'usar_3d'
                => 'sometimes|boolean',

            'descripcion'
                => 'sometimes|nullable|string|max:500',

            'institucion'
                => 'sometimes|nullable|string|max:100',

            'activo'
                => 'sometimes|boolean',
        ]);

        $perimetro->update($data);

        // ─────────────────────────────────────────────
        // Actualizar geometría PostGIS
        // ─────────────────────────────────────────────

        if (
            isset($data['poligono_coordenadas'])
        ) {

            $coords = $data['poligono_coordenadas'];

            if ($coords[0] !== end($coords)) {
                $coords[] = $coords[0];
            }

            $points = collect($coords)
                ->map(fn ($p) => "{$p[0]} {$p[1]}")
                ->implode(',');

            $wkt = "POLYGON(($points))";

            DB::statement("
                UPDATE perimetros
                SET geocerca =
                    ST_GeomFromText(?, 4326)
                WHERE id = ?
            ", [
                $wkt,
                $perimetro->id
            ]);
        }

        return response()->json([

            'message'
                => 'Perímetro actualizado',

            'perimetro'
                => $perimetro->fresh(),
        ]);
    }

    /**
     * Desactivar perímetro
     */
    public function destroy(int $id): JsonResponse
    {
        $perimetro = Perimetro::findOrFail($id);

        $perimetro->update([
            'activo' => false
        ]);

        return response()->json([
            'message' => 'Perímetro desactivado'
        ]);
    }

    /**
     * Importar GeoJSON desde QGIS
     */
    public function importarGeoJson(
        Request $request
    ): JsonResponse {

        $data = $request->validate([

            'nombre'
                => 'required|string|max:100',

            'geojson'
                => 'required|array',

            'descripcion'
                => 'nullable|string|max:500',

            'institucion'
                => 'nullable|string|max:100',
        ]);

        $geojson = $data['geojson'];

        $coords = null;

        // ─────────────────────────────────────────────
        // Detectar tipo GeoJSON
        // ─────────────────────────────────────────────

        if (isset($geojson['type'])) {

            if (
                $geojson['type']
                === 'FeatureCollection'
            ) {

                $coords =
                    $geojson['features'][0]
                    ['geometry']['coordinates'][0]
                    ?? null;

            } elseif (
                $geojson['type']
                === 'Feature'
            ) {

                $coords =
                    $geojson['geometry']
                    ['coordinates'][0]
                    ?? null;

            } elseif (
                $geojson['type']
                === 'Polygon'
            ) {

                $coords =
                    $geojson['coordinates'][0]
                    ?? null;
            }
        }

        if (
            !$coords ||
            count($coords) < 3
        ) {

            return response()->json([
                'error' => 'GeoJSON inválido'
            ], 422);
        }

        // ─────────────────────────────────────────────
        // Cerrar polígono
        // ─────────────────────────────────────────────

        if ($coords[0] !== end($coords)) {
            $coords[] = $coords[0];
        }

        // ─────────────────────────────────────────────
        // WKT Polygon
        // ─────────────────────────────────────────────

        $points = collect($coords)
            ->map(fn ($p) => "{$p[0]} {$p[1]}")
            ->implode(',');

        $wkt = "POLYGON(($points))";

        // ─────────────────────────────────────────────
        // Centroide simple
        // ─────────────────────────────────────────────

        $lats = array_column($coords, 1);
        $lngs = array_column($coords, 0);

        $centroLat =
            array_sum($lats) / count($lats);

        $centroLng =
            array_sum($lngs) / count($lngs);

        // ─────────────────────────────────────────────
        // Crear perímetro
        // ─────────────────────────────────────────────

        $perimetro = Perimetro::create([

            'nombre'
                => $data['nombre'],

            'tipo_perimetro'
                => 'poligono',

            'latitud_centro'
                => $centroLat,

            'longitud_centro'
                => $centroLng,

            'radio_metros'
                => 100,

            'poligono_coordenadas'
                => $coords,

            'descripcion'
                => $data['descripcion'] ?? null,

            'institucion'
                => $data['institucion'] ?? null,

            'activo'
                => true,
        ]);

        // ─────────────────────────────────────────────
        // Guardar geometry real PostGIS
        // ─────────────────────────────────────────────

        DB::statement("
            UPDATE perimetros
            SET geocerca =
                ST_GeomFromText(?, 4326)
            WHERE id = ?
        ", [
            $wkt,
            $perimetro->id
        ]);

        return response()->json([

            'message'
                => 'GeoJSON importado correctamente',

            'perimetro'
                => $perimetro->fresh(),

            'puntos_poligono'
                => count($coords),

            'centroide' => [

                'lat'
                    => $centroLat,

                'lng'
                    => $centroLng,
            ],
        ], 201);
    }
}
