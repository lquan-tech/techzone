<?php

namespace App\Http\Middleware;

use App\Services\StoreMetrics;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackStoreVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('home', 'category.show', 'search', 'product.show', 'advisor', 'cart.add', 'checkout.index', 'checkout.store')
            || $request->isMethod('HEAD') || ! ($device = StoreMetrics::device($request))) {
            return $next($request);
        }
        $response = $next($request);
        $step = match ($request->route()->getName()) {
            'product.show' => 'product_at',
            'cart.add' => 'cart_at',
            'checkout.index' => 'checkout_at',
            'checkout.store' => 'ordered_at',
            default => null,
        };
        if (! $response->isSuccessful() && ! ($response->isRedirect() && $request->attributes->get('store.success'))) {
            return $response;
        }
        $searchResults = $request->attributes->get('store.search_results');
        $session = $request->session();
        $id = $session->get('metrics.id');
        if ($id && $searchResults === null && (! $step || $session->has('metrics.'.$step))) {
            return $response;
        }
        try {
            $id ??= (string) Str::uuid();
            $values = ['id' => $id, 'created_at' => now(), 'device' => $device];
            if ($step) {
                $values[$step] = now();
            }
            DB::table('store_visits')->upsert([$values], ['id'], $step ? ['device', $step] : ['device']);
            if ($searchResults !== null) {
                DB::table('store_visits')->where('id', $id)->incrementEach([
                    'searches' => 1, 'empty_searches' => (int) ($searchResults === 0),
                ]);
            }
            $session->put('metrics.id', $id);
            $session->put('metrics.device', $device);
            if ($step) {
                $session->put('metrics.'.$step, true);
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $response;
    }
}
