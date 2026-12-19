import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\HistoryController::__invoke
 * @see app/Http/Controllers/HistoryController.php:14
 * @route '/history'
 */
const HistoryController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: HistoryController.url(options),
    method: 'get',
})

HistoryController.definition = {
    methods: ["get","head"],
    url: '/history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\HistoryController::__invoke
 * @see app/Http/Controllers/HistoryController.php:14
 * @route '/history'
 */
HistoryController.url = (options?: RouteQueryOptions) => {
    return HistoryController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\HistoryController::__invoke
 * @see app/Http/Controllers/HistoryController.php:14
 * @route '/history'
 */
HistoryController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: HistoryController.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\HistoryController::__invoke
 * @see app/Http/Controllers/HistoryController.php:14
 * @route '/history'
 */
HistoryController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: HistoryController.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\HistoryController::__invoke
 * @see app/Http/Controllers/HistoryController.php:14
 * @route '/history'
 */
    const HistoryControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: HistoryController.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\HistoryController::__invoke
 * @see app/Http/Controllers/HistoryController.php:14
 * @route '/history'
 */
        HistoryControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: HistoryController.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\HistoryController::__invoke
 * @see app/Http/Controllers/HistoryController.php:14
 * @route '/history'
 */
        HistoryControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: HistoryController.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    HistoryController.form = HistoryControllerForm
export default HistoryController