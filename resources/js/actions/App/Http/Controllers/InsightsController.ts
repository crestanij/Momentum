import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
const InsightsController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: InsightsController.url(options),
    method: 'get',
})

InsightsController.definition = {
    methods: ["get","head"],
    url: '/insights',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
InsightsController.url = (options?: RouteQueryOptions) => {
    return InsightsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
InsightsController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: InsightsController.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
InsightsController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: InsightsController.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
    const InsightsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: InsightsController.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
        InsightsControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: InsightsController.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\InsightsController::__invoke
 * @see app/Http/Controllers/InsightsController.php:12
 * @route '/insights'
 */
        InsightsControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: InsightsController.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    InsightsController.form = InsightsControllerForm
export default InsightsController