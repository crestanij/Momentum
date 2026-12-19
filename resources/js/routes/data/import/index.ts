import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\DataTransferController::preview
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
export const preview = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/data/import/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\DataTransferController::preview
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\DataTransferController::preview
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
preview.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\DataTransferController::preview
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
    const previewForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: preview.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\DataTransferController::preview
 * @see app/Http/Controllers/DataTransferController.php:33
 * @route '/data/import/preview'
 */
        previewForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: preview.url(options),
            method: 'post',
        })
    
    preview.form = previewForm