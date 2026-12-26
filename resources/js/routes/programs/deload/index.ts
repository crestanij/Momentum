import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\ProgramController::toggle
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
export const toggle = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggle.url(options),
    method: 'post',
})

toggle.definition = {
    methods: ["post"],
    url: '/programs/deload/toggle',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ProgramController::toggle
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
toggle.url = (options?: RouteQueryOptions) => {
    return toggle.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ProgramController::toggle
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
toggle.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: toggle.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\ProgramController::toggle
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
    const toggleForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: toggle.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\ProgramController::toggle
 * @see app/Http/Controllers/ProgramController.php:165
 * @route '/programs/deload/toggle'
 */
        toggleForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: toggle.url(options),
            method: 'post',
        })
    
    toggle.form = toggleForm
const deload = {
    toggle: Object.assign(toggle, toggle),
}

export default deload