import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/insights',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
        indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    index.form = indexForm
const insights = {
    index: Object.assign(index, index),
}

export default insights