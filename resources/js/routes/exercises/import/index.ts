import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\ExerciseController::preview
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
export const preview = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/exercises/import/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ExerciseController::preview
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ExerciseController::preview
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
preview.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ExerciseController::preview
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
    const previewForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: preview.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ExerciseController::preview
 * @see app/Http/Controllers/ExerciseController.php:130
 * @route '/exercises/import/preview'
 */
        previewForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: preview.url(options),
            method: 'post',
        })
    
    preview.form = previewForm