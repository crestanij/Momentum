import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\DataTransferController::exportJson
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
export const exportJson = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportJson.url(options),
    method: 'get',
})

exportJson.definition = {
    methods: ["get","head"],
    url: '/data/export/json',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DataTransferController::exportJson
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
exportJson.url = (options?: RouteQueryOptions) => {
    return exportJson.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DataTransferController::exportJson
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
exportJson.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportJson.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\DataTransferController::exportJson
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
exportJson.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportJson.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\DataTransferController::exportJson
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
    const exportJsonForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: exportJson.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\DataTransferController::exportJson
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
        exportJsonForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportJson.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\DataTransferController::exportJson
 * @see app/Http/Controllers/DataTransferController.php:13
 * @route '/data/export/json'
 */
        exportJsonForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportJson.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    exportJson.form = exportJsonForm
/**
* @see \App\Http\Controllers\DataTransferController::exportCsv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
export const exportCsv = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportCsv.url(options),
    method: 'get',
})

exportCsv.definition = {
    methods: ["get","head"],
    url: '/data/export/csv',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\DataTransferController::exportCsv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
exportCsv.url = (options?: RouteQueryOptions) => {
    return exportCsv.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DataTransferController::exportCsv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
exportCsv.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportCsv.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\DataTransferController::exportCsv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
exportCsv.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportCsv.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\DataTransferController::exportCsv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
    const exportCsvForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: exportCsv.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\DataTransferController::exportCsv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
        exportCsvForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportCsv.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\DataTransferController::exportCsv
 * @see app/Http/Controllers/DataTransferController.php:23
 * @route '/data/export/csv'
 */
        exportCsvForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportCsv.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    exportCsv.form = exportCsvForm
/**
* @see \App\Http\Controllers\DataTransferController::previewImport
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
export const previewImport = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: previewImport.url(options),
    method: 'post',
})

previewImport.definition = {
    methods: ["post"],
    url: '/data/import/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\DataTransferController::previewImport
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
previewImport.url = (options?: RouteQueryOptions) => {
    return previewImport.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DataTransferController::previewImport
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
previewImport.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: previewImport.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\DataTransferController::previewImport
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
    const previewImportForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: previewImport.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\DataTransferController::previewImport
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
        previewImportForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: previewImport.url(options),
            method: 'post',
        })
    
    previewImport.form = previewImportForm
/**
* @see \App\Http\Controllers\DataTransferController::importMethod
 * @see app/Http/Controllers/DataTransferController.php:42
 * @route '/data/import'
 */
export const importMethod = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(options),
    method: 'post',
})

importMethod.definition = {
    methods: ["post"],
    url: '/data/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\DataTransferController::importMethod
 * @see app/Http/Controllers/DataTransferController.php:42
 * @route '/data/import'
 */
importMethod.url = (options?: RouteQueryOptions) => {
    return importMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DataTransferController::importMethod
 * @see app/Http/Controllers/DataTransferController.php:42
 * @route '/data/import'
 */
importMethod.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importMethod.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\DataTransferController::importMethod
 * @see app/Http/Controllers/DataTransferController.php:42
 * @route '/data/import'
 */
    const importMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: importMethod.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\DataTransferController::importMethod
 * @see app/Http/Controllers/DataTransferController.php:42
 * @route '/data/import'
 */
        importMethodForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: importMethod.url(options),
            method: 'post',
        })
    
    importMethod.form = importMethodForm
const DataTransferController = { exportJson, exportCsv, previewImport, importMethod, import: importMethod }

export default DataTransferController