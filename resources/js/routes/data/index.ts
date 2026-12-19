import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import exportMethod from './export'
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
const data = {
    export: Object.assign(exportMethod, exportMethod),
import: Object.assign(importMethod, importMethod),
}

export default data