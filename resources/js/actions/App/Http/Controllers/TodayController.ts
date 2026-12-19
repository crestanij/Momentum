import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/'
 */
const TodayController980bb49ee7ae63891f1d891d2fbcf1c9 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TodayController980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
    method: 'get',
})

TodayController980bb49ee7ae63891f1d891d2fbcf1c9.definition = {
    methods: ["get","head"],
    url: '/',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/'
 */
TodayController980bb49ee7ae63891f1d891d2fbcf1c9.url = (options?: RouteQueryOptions) => {
    return TodayController980bb49ee7ae63891f1d891d2fbcf1c9.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/'
 */
TodayController980bb49ee7ae63891f1d891d2fbcf1c9.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TodayController980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/'
 */
TodayController980bb49ee7ae63891f1d891d2fbcf1c9.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TodayController980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/'
 */
    const TodayController980bb49ee7ae63891f1d891d2fbcf1c9Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: TodayController980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/'
 */
        TodayController980bb49ee7ae63891f1d891d2fbcf1c9Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: TodayController980bb49ee7ae63891f1d891d2fbcf1c9.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/'
 */
        TodayController980bb49ee7ae63891f1d891d2fbcf1c9Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: TodayController980bb49ee7ae63891f1d891d2fbcf1c9.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    TodayController980bb49ee7ae63891f1d891d2fbcf1c9.form = TodayController980bb49ee7ae63891f1d891d2fbcf1c9Form
    /**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/today'
 */
const TodayController728b68b0364ba639bd25efe66777159b = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TodayController728b68b0364ba639bd25efe66777159b.url(options),
    method: 'get',
})

TodayController728b68b0364ba639bd25efe66777159b.definition = {
    methods: ["get","head"],
    url: '/today',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/today'
 */
TodayController728b68b0364ba639bd25efe66777159b.url = (options?: RouteQueryOptions) => {
    return TodayController728b68b0364ba639bd25efe66777159b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/today'
 */
TodayController728b68b0364ba639bd25efe66777159b.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TodayController728b68b0364ba639bd25efe66777159b.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/today'
 */
TodayController728b68b0364ba639bd25efe66777159b.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TodayController728b68b0364ba639bd25efe66777159b.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/today'
 */
    const TodayController728b68b0364ba639bd25efe66777159bForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: TodayController728b68b0364ba639bd25efe66777159b.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/today'
 */
        TodayController728b68b0364ba639bd25efe66777159bForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: TodayController728b68b0364ba639bd25efe66777159b.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\TodayController::__invoke
 * @see app/Http/Controllers/TodayController.php:16
 * @route '/today'
 */
        TodayController728b68b0364ba639bd25efe66777159bForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: TodayController728b68b0364ba639bd25efe66777159b.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    TodayController728b68b0364ba639bd25efe66777159b.form = TodayController728b68b0364ba639bd25efe66777159bForm

/**
* Multiple routes resolve to \App\Http\Controllers\TodayController::TodayController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `TodayController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const TodayController = {
    '/': TodayController980bb49ee7ae63891f1d891d2fbcf1c9,
    '/today': TodayController728b68b0364ba639bd25efe66777159b,
}

export default TodayController