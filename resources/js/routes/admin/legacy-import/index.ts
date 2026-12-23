import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\LegacyImportController::index
 * @see app/Http/Controllers/Admin/LegacyImportController.php:18
 * @route '/admin/legacy-import'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/legacy-import',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\LegacyImportController::index
 * @see app/Http/Controllers/Admin/LegacyImportController.php:18
 * @route '/admin/legacy-import'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegacyImportController::index
 * @see app/Http/Controllers/Admin/LegacyImportController.php:18
 * @route '/admin/legacy-import'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Admin\LegacyImportController::index
 * @see app/Http/Controllers/Admin/LegacyImportController.php:18
 * @route '/admin/legacy-import'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Admin\LegacyImportController::index
 * @see app/Http/Controllers/Admin/LegacyImportController.php:18
 * @route '/admin/legacy-import'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Admin\LegacyImportController::index
 * @see app/Http/Controllers/Admin/LegacyImportController.php:18
 * @route '/admin/legacy-import'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Admin\LegacyImportController::index
 * @see app/Http/Controllers/Admin/LegacyImportController.php:18
 * @route '/admin/legacy-import'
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
/**
* @see \App\Http\Controllers\Admin\LegacyImportController::upload
 * @see app/Http/Controllers/Admin/LegacyImportController.php:48
 * @route '/admin/legacy-import/upload'
 */
export const upload = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upload.url(options),
    method: 'post',
})

upload.definition = {
    methods: ["post"],
    url: '/admin/legacy-import/upload',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\LegacyImportController::upload
 * @see app/Http/Controllers/Admin/LegacyImportController.php:48
 * @route '/admin/legacy-import/upload'
 */
upload.url = (options?: RouteQueryOptions) => {
    return upload.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegacyImportController::upload
 * @see app/Http/Controllers/Admin/LegacyImportController.php:48
 * @route '/admin/legacy-import/upload'
 */
upload.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upload.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\LegacyImportController::upload
 * @see app/Http/Controllers/Admin/LegacyImportController.php:48
 * @route '/admin/legacy-import/upload'
 */
    const uploadForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: upload.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\LegacyImportController::upload
 * @see app/Http/Controllers/Admin/LegacyImportController.php:48
 * @route '/admin/legacy-import/upload'
 */
        uploadForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: upload.url(options),
            method: 'post',
        })
    
    upload.form = uploadForm
/**
* @see \App\Http\Controllers\Admin\LegacyImportController::preview
 * @see app/Http/Controllers/Admin/LegacyImportController.php:97
 * @route '/admin/legacy-import/preview'
 */
export const preview = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/admin/legacy-import/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\LegacyImportController::preview
 * @see app/Http/Controllers/Admin/LegacyImportController.php:97
 * @route '/admin/legacy-import/preview'
 */
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegacyImportController::preview
 * @see app/Http/Controllers/Admin/LegacyImportController.php:97
 * @route '/admin/legacy-import/preview'
 */
preview.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\LegacyImportController::preview
 * @see app/Http/Controllers/Admin/LegacyImportController.php:97
 * @route '/admin/legacy-import/preview'
 */
    const previewForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: preview.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\LegacyImportController::preview
 * @see app/Http/Controllers/Admin/LegacyImportController.php:97
 * @route '/admin/legacy-import/preview'
 */
        previewForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: preview.url(options),
            method: 'post',
        })
    
    preview.form = previewForm
/**
* @see \App\Http\Controllers\Admin\LegacyImportController::execute
 * @see app/Http/Controllers/Admin/LegacyImportController.php:134
 * @route '/admin/legacy-import/execute'
 */
export const execute = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: execute.url(options),
    method: 'post',
})

execute.definition = {
    methods: ["post"],
    url: '/admin/legacy-import/execute',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Admin\LegacyImportController::execute
 * @see app/Http/Controllers/Admin/LegacyImportController.php:134
 * @route '/admin/legacy-import/execute'
 */
execute.url = (options?: RouteQueryOptions) => {
    return execute.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\LegacyImportController::execute
 * @see app/Http/Controllers/Admin/LegacyImportController.php:134
 * @route '/admin/legacy-import/execute'
 */
execute.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: execute.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\Admin\LegacyImportController::execute
 * @see app/Http/Controllers/Admin/LegacyImportController.php:134
 * @route '/admin/legacy-import/execute'
 */
    const executeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: execute.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Admin\LegacyImportController::execute
 * @see app/Http/Controllers/Admin/LegacyImportController.php:134
 * @route '/admin/legacy-import/execute'
 */
        executeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: execute.url(options),
            method: 'post',
        })
    
    execute.form = executeForm
const legacyImport = {
    index: Object.assign(index, index),
upload: Object.assign(upload, upload),
preview: Object.assign(preview, preview),
execute: Object.assign(execute, execute),
}

export default legacyImport