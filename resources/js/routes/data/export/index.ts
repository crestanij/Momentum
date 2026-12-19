import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\DataTransferController::json
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
export const json = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: json.url(options),
    method: 'get',
})

json.definition = {
    methods: ["get","head"],
    url: '/data/export/json',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DataTransferController::json
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
json.url = (options?: RouteQueryOptions) => {
    return json.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DataTransferController::json
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
json.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: json.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\DataTransferController::json
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
json.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: json.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\DataTransferController::json
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
    const jsonForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: json.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\DataTransferController::json
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
        jsonForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: json.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\DataTransferController::json
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
        jsonForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: json.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    json.form = jsonForm
/**
* @see \App\Http\Controllers\DataTransferController::csv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
export const csv = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: csv.url(options),
    method: 'get',
})

csv.definition = {
    methods: ["get","head"],
    url: '/data/export/csv',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DataTransferController::csv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
csv.url = (options?: RouteQueryOptions) => {
    return csv.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DataTransferController::csv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
csv.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: csv.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\DataTransferController::csv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
csv.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: csv.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\DataTransferController::csv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
    const csvForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: csv.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\DataTransferController::csv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
        csvForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: csv.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\DataTransferController::csv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
        csvForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: csv.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    csv.form = csvForm
const exportMethod = {
    json: Object.assign(json, json),
csv: Object.assign(csv, csv),
}

export default exportMethod