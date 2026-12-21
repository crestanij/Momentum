import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\AppearanceController::update
 * @see app/Http/Controllers/Settings/AppearanceController.php:25
 * @route '/settings/appearance'
 */
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/settings/appearance',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\Settings\AppearanceController::update
 * @see app/Http/Controllers/Settings/AppearanceController.php:25
 * @route '/settings/appearance'
 */
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\AppearanceController::update
 * @see app/Http/Controllers/Settings/AppearanceController.php:25
 * @route '/settings/appearance'
 */
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

    /**
* @see \App\Http\Controllers\Settings\AppearanceController::update
 * @see app/Http/Controllers/Settings/AppearanceController.php:25
 * @route '/settings/appearance'
 */
    const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: update.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\Settings\AppearanceController::update
 * @see app/Http/Controllers/Settings/AppearanceController.php:25
 * @route '/settings/appearance'
 */
        updateForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: update.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    update.form = updateForm
const appearance = {
    update: Object.assign(update, update),
}

export default appearance