import type { ExerciseSummary, ExerciseType, Laterality } from '@/types';
import { EXERCISE_POSES, type ExercisePoseSpec } from './exerciseGuidePoses';

export interface ExerciseGuide {
    id: string;
    title: string;
    muscles: string;
    aliases: string[];
    setup: string;
    tips: string[];
    mistake: string;
    breathing: string;
    pose: ExercisePoseSpec;
}

interface RawGuideEntry {
    id: string;
    title: string;
    muscles: string;
    aliases: string[];
    setup: string;
    tips: string[];
    mistake: string;
    breathing: string;
}

const RAW_GUIDES: RawGuideEntry[] = [
    {
        id: 'bulgarian-split-squat',
        title: 'Bulgarian Split Squat',
        muscles: 'Quads & Glutes',
        aliases: ['bulgarian split squat', 'bss', 'rear foot elevated split squat', 'rfess'],
        setup: 'Stand about 2 feet in front of a bench and rest the top of your rear foot lightly on the pad.',
        tips: [
            'Keep 80%+ of your weight on the front foot; the back foot is only for balance.',
            'Drop your hips straight down with a slight forward torso lean.',
            'Drive up through the whole front foot while keeping your front knee tracking over toes.',
        ],
        mistake: 'Pushing off the back foot or leaning too far back and overarching your lower back.',
        breathing: 'Inhale as you lower down, exhale as you drive up.',
    },
    {
        id: 'kb-tibialis-raise',
        title: 'Kettlebell Tibialis Raise',
        muscles: 'Shins (Tibialis Anterior)',
        aliases: [
            'kettlebell tibialis raise',
            'kb tibialis raise',
            'seated tibialis raise',
            'seated kettlebell tibialis raise',
            'kettlebell tib raise',
            'kb tib raise',
            'weighted tibialis raise',
        ],
        setup: 'Sit on a bench with your lower leg supported and your ankle hanging just past the front edge. Hook the kettlebell handle securely over your forefoot.',
        tips: [
            'Keep your lower leg and knee resting steady on the bench throughout.',
            'Pull your toes sharply back toward your shin through full range of motion.',
            'Pause briefly at the top squeeze, then lower the kettlebell with control.',
        ],
        mistake: 'Lifting your knee off the bench or swinging the leg instead of isolating ankle dorsiflexion.',
        breathing: 'Exhale as you pull your toes up, inhale as you lower.',
    },
    {
        id: 'wall-tibialis-raise',
        title: 'Wall Tibialis Raise',
        muscles: 'Shins (Tibialis Anterior)',
        aliases: ['wall tibialis raise', 'bodyweight tibialis raise', 'standing tibialis raise', 'wall tib raise'],
        setup: 'Lean your glutes and upper back against a wall with your feet planted 30–50 cm in front of you.',
        tips: [
            'Keep your knees straight (not hyperextended) and heels grounded.',
            'Pull both forefeet up toward your shins as high as possible.',
            'Pause for a beat at the top, then lower smoothly without slapping your feet down.',
        ],
        mistake: 'Bending the knees or rushing the lowering phase.',
        breathing: 'Exhale on the lift, inhale on the lower.',
    },
    {
        id: 'rdl',
        title: 'Romanian Deadlift (RDL)',
        muscles: 'Hamstrings & Glutes',
        aliases: ['rdl', 'romanian deadlift', 'stiff leg deadlift', 'stiff legged deadlift'],
        setup: 'Stand tall with feet hip-width apart, holding weights close against the front of your thighs.',
        tips: [
            'Keep a soft, fixed knee bend and push your hips straight back toward the wall behind you.',
            'Keep the weights skimming close down your thighs and shins with a flat, neutral spine.',
            'Stop once your hips stop moving back (around mid-shin), then squeeze glutes to stand tall.',
        ],
        mistake: 'Rounding the lower back or bending the knees deeply like a squat.',
        breathing: 'Inhale as you hinge back, exhale as you drive your hips forward.',
    },
    {
        id: 'single-leg-rdl',
        title: 'Single Leg RDL',
        muscles: 'Hamstrings, Glutes & Balance',
        aliases: ['single leg rdl', 'single leg romanian deadlift', 'sl rdl', 'slrdl', 'one leg rdl', 'unilateral rdl'],
        setup: 'Balance tall on one planted leg with a soft knee, holding weight in front of your thigh.',
        tips: [
            'Move your torso and back leg together as one straight seesaw from head to heel.',
            'Keep your hips square to the floor—avoid letting the lifted hip rotate open.',
            'Press your standing big toe and heel firmly into the floor for stability.',
        ],
        mistake: 'Opening the lifted hip outward or letting the back leg droop while rounding your back.',
        breathing: 'Inhale as you hinge into the T-shape, exhale as you pull back up.',
    },
    {
        id: 'plank',
        title: 'Forearm Plank',
        muscles: 'Core & Glutes',
        aliases: ['plank', 'forearm plank', 'elbow plank', 'front plank'],
        setup: 'Place forearms flat on the mat with elbows stacked directly under your shoulders and toes tucked.',
        tips: [
            'Form one straight line from your head through your hips to your heels.',
            'Squeeze your glutes and gently tuck your ribs down toward your pelvis.',
            'Look down between your hands so your neck stays long and neutral.',
        ],
        mistake: 'Letting your hips sag toward the floor or piking them high into the air.',
        breathing: 'Take slow, steady nasal breaths while keeping your core braced.',
    },
    {
        id: 'glute-bridge',
        title: 'Glute Bridge',
        muscles: 'Glutes',
        aliases: ['glute bridge', 'hip bridge', 'floor bridge', 'bridge'],
        setup: 'Lie on your back with knees bent and feet planted flat close enough that shins are vertical at the top.',
        tips: [
            'Drive through your heels and squeeze your glutes to lift your hips.',
            'Form a straight diagonal line from shoulders to hips to knees at the top.',
            'Keep your ribs tucked down so the lift comes from your glutes, not your lower back.',
        ],
        mistake: 'Overarching the lower back and flaring the ribcage at the top.',
        breathing: 'Exhale as you drive up, inhale as you lower smoothly.',
    },
    {
        id: 'hamstring-bridge',
        title: 'Hamstring Bridge',
        muscles: 'Hamstrings',
        aliases: ['hamstring bridge', 'long lever bridge', 'long lever hamstring bridge', 'heel bridge'],
        setup: 'Lie on your back and walk your feet further out than a glute bridge (~120–135° knee bend) with toes lifted so only your heels contact the floor.',
        tips: [
            'Dig your heels down and imagine pulling them back toward your hips as you lift.',
            'Lift to a moderate height—keep tension strictly in the backs of your thighs.',
            'Lower slowly under control without letting your feet slide.',
        ],
        mistake: 'Tucking feet too close to your glutes (which shifts the work away from the hamstrings).',
        breathing: 'Exhale as you press through heels and lift, inhale as you lower.',
    },
    {
        id: 'chair-squat',
        title: 'Chair Squat',
        muscles: 'Quads & Glutes',
        aliases: ['chair squat', 'box squat', 'sit to stand', 'bench squat'],
        setup: 'Stand tall just in front of a chair or box with feet shoulder-width apart.',
        tips: [
            'Push your hips back toward the seat while reaching arms forward for counterbalance.',
            'Lightly tap the chair under control—keep your legs engaged instead of plopping down.',
            'Drive through your full foot to stand back up tall.',
        ],
        mistake: 'Dropping heavily onto the chair or rocking backward to build momentum.',
        breathing: 'Inhale as you sit back, exhale as you stand up.',
    },
    {
        id: 'squat',
        title: 'Squat',
        muscles: 'Quads, Glutes & Core',
        aliases: ['squat', 'air squat', 'bodyweight squat', 'back squat', 'front squat', 'sumo squat'],
        setup: 'Stand with feet roughly shoulder-width apart and toes turned slightly outward.',
        tips: [
            'Brace your core and sit your hips back and down while keeping your chest proud.',
            'Track your knees in line with your toes without letting them collapse inward.',
            'Drive evenly through your midfoot and heel to stand tall.',
        ],
        mistake: 'Heels lifting off the floor or knees caving inward on the way up.',
        breathing: 'Inhale on the descent, exhale as you drive up.',
    },
    {
        id: 'goblet-squat',
        title: 'Goblet Squat',
        muscles: 'Quads, Glutes & Core',
        aliases: ['goblet squat', 'kettlebell goblet squat', 'dumbbell goblet squat'],
        setup: 'Hold a dumbbell or kettlebell tight against your chest with elbows tucked down.',
        tips: [
            'Keep the weight close to your sternum to help maintain an upright torso.',
            'Drop your elbows inside your knees at the bottom of the squat.',
            'Stand tall by driving evenly through your whole foot.',
        ],
        mistake: 'Letting the weight pull your chest forward and rounding your upper back.',
        breathing: 'Inhale down, exhale on the way up.',
    },
    {
        id: 'lunge',
        title: 'Lunge',
        muscles: 'Quads & Glutes',
        aliases: ['lunge', 'forward lunge', 'reverse lunge', 'walking lunge', 'split squat', 'static lunge'],
        setup: 'Start in a tall stance with feet hip-width apart (not on a tightrope) for stability.',
        tips: [
            'Lower your back knee smoothly toward the floor while keeping your torso tall.',
            'Aim for roughly 90° angles at both knees at the bottom.',
            'Drive up strongly through your front foot.',
        ],
        mistake: 'Stepping too narrowly (losing balance) or letting the front heel pop up.',
        breathing: 'Inhale as you lower, exhale as you press back up.',
    },
    {
        id: 'hip-thrust',
        title: 'Hip Thrust',
        muscles: 'Glutes & Hamstrings',
        aliases: ['hip thrust', 'glute thrust', 'barbell hip thrust', 'bench hip thrust'],
        setup: 'Rest your upper back (just below shoulder blades) against a bench with feet planted flat.',
        tips: [
            'Keep your chin gently tucked and eyes looking forward throughout the rep.',
            'Drive through your heels until your torso is parallel to the floor and shins are vertical.',
            'Pause for a full squeeze at the top without overarching your lower back.',
        ],
        mistake: 'Throwing your head back or arching your lower back instead of extending through the hips.',
        breathing: 'Exhale at the top lockout, inhale as you lower.',
    },
    {
        id: 'calf-raise',
        title: 'Calf Raise',
        muscles: 'Calves (Gastrocnemius & Soleus)',
        aliases: ['calf raise', 'standing calf raise', 'heel raise', 'single leg calf raise', 'seated calf raise'],
        setup: 'Stand tall with feet hip-width apart (optionally on the edge of a step for extra range).',
        tips: [
            'Press straight up onto the balls of your feet, focusing pressure through your big toe.',
            'Pause for a full second at the top to eliminate bounce.',
            'Lower your heels slowly under control.',
        ],
        mistake: 'Bouncing quickly at the bottom or rolling onto the outside edges of your feet.',
        breathing: 'Exhale as you rise, inhale as you lower.',
    },
    {
        id: 'step-up',
        title: 'Step-Up',
        muscles: 'Quads & Glutes',
        aliases: ['step up', 'step-up', 'box step up', 'bench step up'],
        setup: 'Place your entire working foot firmly on top of a sturdy box or bench.',
        tips: [
            'Lean slightly forward over your top foot and drive straight up without pushing off the back foot.',
            'Stand tall at the top before slowly lowering back down.',
            'Control the descent all the way until your back foot lightly touches the floor.',
        ],
        mistake: 'Pushing off the trailing leg or dropping rapidly back to the floor.',
        breathing: 'Exhale as you step up, inhale as you lower down.',
    },
    {
        id: 'deadlift',
        title: 'Deadlift',
        muscles: 'Posterior Chain (Glutes, Hamstrings, Back)',
        aliases: ['deadlift', 'conventional deadlift', 'sumo deadlift', 'trap bar deadlift'],
        setup: 'Stand with midfoot under the bar, hinge hips back, grip just outside knees, and flatten your back.',
        tips: [
            'Engage your lats (think "protect your armpits") before lifting the weight off the floor.',
            'Push the floor away with your legs so hips and chest rise together.',
            'Lock out tall by squeezing your glutes—no need to lean back at the top.',
        ],
        mistake: 'Jerking the weight off the floor with a rounded back or shooting the hips up first.',
        breathing: 'Brace on a deep inhale at the bottom, exhale near the top lockout.',
    },
    {
        id: 'kettlebell-swing',
        title: 'Kettlebell Swing',
        muscles: 'Glutes, Hamstrings & Core',
        aliases: ['kettlebell swing', 'kb swing', 'russian kettlebell swing', 'russian swing'],
        setup: 'Stand with feet slightly wider than hip-width and hike the kettlebell back high between your thighs.',
        tips: [
            'Snap your hips forward powerfully—the arms are just ropes guiding the bell.',
            'Lock out tall like a standing plank at the top as the bell floats to chest height.',
            'Wait until your forearms touch your hips before hinging back for the next rep.',
        ],
        mistake: 'Squatting up and down or lifting the bell with your shoulders instead of hinging.',
        breathing: 'Sharp exhale at the top hip snap, inhale on the backswing.',
    },
    {
        id: 'push-up',
        title: 'Push-Up',
        muscles: 'Chest, Shoulders & Triceps',
        aliases: ['push up', 'push-up', 'pushup', 'knee push up', 'knee push-up'],
        setup: 'Start in a strong high plank with hands slightly wider than shoulders and core braced.',
        tips: [
            'Keep your body in one rigid straight line from head to heels.',
            'Tuck elbows at roughly a 45° angle (arrow shape, not a wide T).',
            'Lower chest smoothly toward the floor, then press cleanly to full lockout.',
        ],
        mistake: 'Flaring elbows straight out to the sides or letting the hips sag.',
        breathing: 'Inhale as you lower, exhale as you press up.',
    },
    {
        id: 'incline-push-up',
        title: 'Incline Push-Up',
        muscles: 'Chest, Shoulders & Triceps',
        aliases: ['incline push up', 'incline push-up', 'elevated push up', 'bench push up', 'wall push up'],
        setup: 'Place hands firmly on the edge of a sturdy bench or box and step feet back into a straight line.',
        tips: [
            'Keep glutes and abs tight so your hips stay aligned with your shoulders.',
            'Lower your chest smoothly toward the edge of the bench with elbows at ~45°.',
            'Press away smoothly while keeping shoulders down away from your ears.',
        ],
        mistake: 'Letting the hips drop forward or shrugging the shoulders.',
        breathing: 'Inhale down, exhale on the press.',
    },
    {
        id: 'bench-press',
        title: 'Bench Press',
        muscles: 'Chest, Shoulders & Triceps',
        aliases: ['bench press', 'chest press', 'floor press', 'incline bench press', 'incline press'],
        setup: 'Lie back on the bench with feet planted flat, shoulder blades gently pinched together.',
        tips: [
            'Lower the weight with control to mid-chest level with elbows around 45°.',
            'Keep your wrists stacked directly over your elbows throughout the press.',
            'Press smoothly back up without losing shoulder-blade stability.',
        ],
        mistake: 'Bouncing off the chest or flaring elbows wide to 90°.',
        breathing: 'Inhale on the way down, exhale as you press up.',
    },
    {
        id: 'dumbbell-row',
        title: 'Bent-Over Row',
        muscles: 'Upper Back & Lats',
        aliases: ['row', 'bent over row', 'bent-over row', 'one arm row', 'single arm row', 'chest supported row', 'inverted row', 'cable row'],
        setup: 'Hinge at the hips with a flat back and soft knees, letting arms hang straight down.',
        tips: [
            'Drive your elbow back toward your hip rather than pulling straight up to your shoulder.',
            'Pause briefly at the top to squeeze your shoulder blade back.',
            'Lower the weight all the way down under control without twisting your torso.',
        ],
        mistake: 'Using momentum to jerk the weight up or rounding the lower back.',
        breathing: 'Exhale as you pull, inhale as you lower.',
    },
    {
        id: 'overhead-press',
        title: 'Overhead Press',
        muscles: 'Shoulders & Triceps',
        aliases: ['overhead press', 'shoulder press', 'military press', 'ohp', 'arnold press', 'push press'],
        setup: 'Stand tall with weights racked at shoulder height, ribs stacked over hips, and core braced.',
        tips: [
            'Press straight overhead until biceps finish next to your ears.',
            'Squeeze glutes and abs to prevent your lower back from arching.',
            'Lower back to shoulder height with control.',
        ],
        mistake: 'Leaning backward and flaring the ribcage as the weight goes overhead.',
        breathing: 'Exhale as you press overhead, inhale as you lower.',
    },
    {
        id: 'lateral-raise',
        title: 'Lateral Raise',
        muscles: 'Side Delts (Shoulders)',
        aliases: ['lateral raise', 'side raise', 'side lateral raise', 'shoulder raise'],
        setup: 'Stand tall holding light weights by your sides with a slight soft bend in your elbows.',
        tips: [
            'Lead with your elbows and raise arms out to shoulder height.',
            'Keep your traps relaxed—avoid shrugging your shoulders toward your ears.',
            'Lower slowly to keep constant tension on the side delts.',
        ],
        mistake: 'Swinging your torso for momentum or lifting too high past shoulder level.',
        breathing: 'Exhale on the raise, inhale on the slow lower.',
    },
    {
        id: 'bicep-curl',
        title: 'Bicep Curl',
        muscles: 'Biceps & Forearms',
        aliases: ['bicep curl', 'biceps curl', 'curl', 'hammer curl', 'preacher curl', 'concentration curl', 'ez bar curl'],
        setup: 'Stand tall with elbows pinned gently by your sides and palms facing forward (or neutral for hammer curls).',
        tips: [
            'Keep upper arms still—only your forearms should hinge at the elbow.',
            'Squeeze your biceps firmly at the top without swinging your torso.',
            'Lower all the way down slowly for full range of motion.',
        ],
        mistake: 'Rocking the lower back to swing the weight up.',
        breathing: 'Exhale as you curl up, inhale as you lower.',
    },
    {
        id: 'tricep-dip',
        title: 'Tricep Dip',
        muscles: 'Triceps & Front Shoulders',
        aliases: ['tricep dip', 'triceps dip', 'bench dip', 'chair dip', 'dip', 'dips'],
        setup: 'Place hands on the edge of a bench behind you with fingers pointing forward and hips close to the edge.',
        tips: [
            'Keep your back skimming close to the bench as you lower.',
            'Bend elbows straight behind you until upper arms are roughly parallel to the floor.',
            'Press up smoothly through your palms while keeping shoulders down.',
        ],
        mistake: 'Dropping too deep with rounded shoulders or sliding hips far away from the bench.',
        breathing: 'Inhale as you lower, exhale as you press up.',
    },
    {
        id: 'pull-up',
        title: 'Pull-Up / Chin-Up',
        muscles: 'Lats, Upper Back & Biceps',
        aliases: ['pull up', 'pull-up', 'pullup', 'chin up', 'chin-up', 'chinup', 'assisted pull up', 'lat pulldown'],
        setup: 'Grip the bar cleanly and start from an active hang with shoulders drawn slightly down.',
        tips: [
            'Initiate the pull by driving your elbows down toward your ribs.',
            'Keep your core tight and avoid kicking or swinging your legs.',
            'Lower all the way back down smoothly under control.',
        ],
        mistake: 'Half-reps without full extension or craning the chin forward with rounded shoulders.',
        breathing: 'Exhale as you pull up, inhale as you lower.',
    },
    {
        id: 'crunch',
        title: 'Crunch',
        muscles: 'Abs (Rectus Abdominis)',
        aliases: ['crunch', 'crunches', 'ab crunch', 'sit up', 'sit-up', 'situp', 'bicycle crunch'],
        setup: 'Lie on your back with knees bent, feet flat on the floor, and fingertips resting lightly by your temples.',
        tips: [
            'Press your lower back gently into the mat and curl your shoulder blades up.',
            'Think about bringing your ribs toward your pelvis rather than pulling on your neck.',
            'Lower smoothly without fully relaxing your abs between reps.',
        ],
        mistake: 'Yanking your head forward with your hands.',
        breathing: 'Exhale firmly as you curl up, inhale as you lower.',
    },
    {
        id: 'dead-bug',
        title: 'Dead Bug',
        muscles: 'Deep Core & Stability',
        aliases: ['dead bug', 'deadbug'],
        setup: 'Lie on your back with arms reaching straight up and knees bent 90° over your hips.',
        tips: [
            'Press your lower back flat into the mat—zero gap under your spine.',
            'Slowly extend opposite arm and leg away while keeping the other side still.',
            'Stop before your lower back begins to arch, then return smoothly.',
        ],
        mistake: 'Letting the lower back arch off the mat as the leg lowers.',
        breathing: 'Exhale slowly as you extend arm & leg, inhale as you return.',
    },
    {
        id: 'bird-dog',
        title: 'Bird-Dog',
        muscles: 'Core, Glutes & Spine Stability',
        aliases: ['bird dog', 'bird-dog', 'birddog'],
        setup: 'Start on hands and knees with wrists under shoulders and knees under hips.',
        tips: [
            'Reach your opposite arm forward and leg straight back as if balancing a cup on your lower back.',
            'Squeeze your glute on the extended leg without lifting it higher than hip height.',
            'Pause cleanly at full extension before switching sides.',
        ],
        mistake: 'Rotating the hips open or arching the lower back by kicking the leg too high.',
        breathing: 'Exhale as you reach long, inhale as you return.',
    },
    {
        id: 'mountain-climber',
        title: 'Mountain Climber',
        muscles: 'Core, Hip Flexors & Conditioning',
        aliases: ['mountain climber', 'mountain climbers'],
        setup: 'Start in a crisp high plank with shoulders stacked directly over your wrists.',
        tips: [
            'Drive one knee smoothly toward your chest while keeping your hips low and level.',
            'Push the floor away through your hands so your shoulders stay active.',
            'Move with rhythm rather than bouncing your hips up and down.',
        ],
        mistake: 'Letting the hips bounce high into the air or drifting shoulders behind wrists.',
        breathing: 'Keep a steady, rhythmic exhale on each knee drive.',
    },
    {
        id: 'high-plank',
        title: 'High Plank',
        muscles: 'Core, Shoulders & Glutes',
        aliases: ['high plank', 'straight arm plank', 'push up plank'],
        setup: 'Stack wrists directly under shoulders, spread fingers wide, and step back onto your toes.',
        tips: [
            'Push the floor away lightly to keep your shoulder blades stable.',
            'Squeeze glutes and brace abs so your body forms one clean diagonal line.',
            'Keep your gaze down between your thumbs for a neutral neck.',
        ],
        mistake: 'Sagging through the lower back or locking shoulders into a shrug.',
        breathing: 'Slow, controlled nasal breaths throughout the hold.',
    },
    {
        id: 'side-plank',
        title: 'Side Plank',
        muscles: 'Obliques & Lateral Hip',
        aliases: ['side plank', 'lateral plank'],
        setup: 'Stack your bottom elbow directly under your shoulder with feet stacked or staggered.',
        tips: [
            'Drive your bottom hip high so your body forms a straight line from head to ankles.',
            'Keep your top shoulder stacked directly over your bottom shoulder—don’t roll forward.',
            'Press your bottom forearm firmly into the mat.',
        ],
        mistake: 'Letting the bottom hip sink toward the floor or rolling the chest downward.',
        breathing: 'Steady, calm breaths without holding your breath.',
    },
    {
        id: 'wall-sit',
        title: 'Wall Sit',
        muscles: 'Quads & Endurance',
        aliases: ['wall sit', 'wall squat', 'isometric wall sit'],
        setup: 'Slide your back down a wall until thighs are parallel to the floor and knees are directly over ankles.',
        tips: [
            'Keep your upper and lower back flat against the wall.',
            'Press evenly through your whole foot rather than resting hands on your thighs.',
            'Keep knees tracking straight ahead, hip-width apart.',
        ],
        mistake: 'Placing hands on knees for support or letting knees drift past toes.',
        breathing: 'Steady, unhurried breaths to stay calm through the burn.',
    },
    {
        id: 'hollow-body-hold',
        title: 'Hollow Body Hold',
        muscles: 'Anterior Core',
        aliases: ['hollow body hold', 'hollow hold', 'hollow body'],
        setup: 'Lie on your back, press your lower back flat into the mat, and lift shoulder blades and legs slightly.',
        tips: [
            'Your lower back must stay glued to the floor the entire time.',
            'Scale difficulty by raising legs slightly higher or tucking knees if your back lifts.',
            'Keep your chin gently tucked without straining your neck.',
        ],
        mistake: 'Lowering legs too far and letting the lower back arch off the mat.',
        breathing: 'Short, controlled breaths while keeping the ribcage knitted down.',
    },
    {
        id: 'dead-hang',
        title: 'Dead Hang',
        muscles: 'Grip, Forearms & Shoulder Decompression',
        aliases: ['dead hang', 'bar hang', 'active hang', 'passive hang'],
        setup: 'Grip an overhead bar shoulder-width apart with thumbs wrapped securely around the bar.',
        tips: [
            'Allow your body to hang long and let your spine decompress.',
            'Keep a light shoulder engagement if passive hanging feels pinchy.',
            'Relax your jaw and legs while maintaining a strong grip.',
        ],
        mistake: 'Swinging or shrugging with neck tension.',
        breathing: 'Deep, slow inhales and long exhales.',
    },
    {
        id: 'glute-bridge-hold',
        title: 'Glute Bridge Hold',
        muscles: 'Glutes & Posterior Core',
        aliases: ['glute bridge hold', 'isometric glute bridge', 'bridge hold', 'single leg glute bridge hold'],
        setup: 'Lift into a clean glute bridge with shins vertical and shoulders resting comfortably on the mat.',
        tips: [
            'Maintain a straight line from shoulders to knees for the entire hold.',
            'Keep glutes actively squeezed and ribs gently tucked down.',
            'Press evenly through both heels (or your planted heel if unilateral).',
        ],
        mistake: 'Gradually letting hips droop or overarching the lower back.',
        breathing: 'Steady, smooth breaths without losing your core brace.',
    },
    {
        id: 'single-leg-balance',
        title: 'Single-Leg Balance',
        muscles: 'Ankle Stabilizers, Glute Medius & Balance',
        aliases: ['single leg balance', 'single-leg balance', 'one leg balance', 'balance hold', 'stork stand'],
        setup: 'Stand tall on one foot with a micro-bend in the standing knee and hands relaxed.',
        tips: [
            'Create a stable foot tripod: press your big toe, pinky toe, and heel into the floor.',
            'Keep your hips level—avoid letting the lifted hip drop.',
            'Pick a steady focal point ahead of you.',
        ],
        mistake: 'Locking the standing knee stiffly or gripping the floor with curled toes.',
        breathing: 'Calm, steady breathing.',
    },
    {
        id: 'hip-flexor-stretch',
        title: 'Hip Flexor Stretch',
        muscles: 'Hip Flexors & Quads',
        aliases: ['hip flexor stretch', 'kneeling hip flexor stretch', 'half kneeling hip flexor stretch', 'couch stretch', 'lunge stretch'],
        setup: 'Kneel on one knee (use a mat or pad) with your front foot planted ahead at a 90° angle.',
        tips: [
            'Tuck your tailbone under and squeeze the glute of your back leg first.',
            'Shift your hips gently forward only until you feel a clean stretch in the front of the back hip.',
            'Keep your torso tall—no need to arch your lower back.',
        ],
        mistake: 'Lunging far forward with an arched lower back instead of tucking the pelvis.',
        breathing: 'Slow nasal inhales, long relaxing exhales.',
    },
    {
        id: 'hamstring-stretch',
        title: 'Hamstring Stretch',
        muscles: 'Hamstrings & Calves',
        aliases: ['hamstring stretch', 'seated hamstring stretch', 'standing hamstring stretch', 'forward fold', 'toe touch stretch'],
        setup: 'Extend one leg straight in front of you with heel grounded and toes gently pulled back.',
        tips: [
            'Hinge forward from your hips with a tall, long spine rather than rounding your shoulders.',
            'Stop at gentle, comfortable tension—never force into sharp pain.',
            'Soften your knee slightly if you feel pull behind the kneecap.',
        ],
        mistake: 'Rounding the upper back heavily just to reach your toes.',
        breathing: 'Relax slightly deeper into the stretch on each slow exhale.',
    },
    {
        id: 'pigeon-pose',
        title: 'Pigeon Pose',
        muscles: 'Glutes & Outer Hips',
        aliases: ['pigeon pose', 'pigeon stretch', 'pigeon', 'glute stretch pigeon'],
        setup: 'Bring your front shin angled comfortably across the mat and extend your back leg straight behind you.',
        tips: [
            'Keep your hips as square to the mat as comfortable (place a folded towel under your hip if needed).',
            'Keep your front foot gently flexed to protect your knee.',
            'Stay propped on hands or lower gently onto forearms as your hip opens.',
        ],
        mistake: 'Forcing the shin parallel to the front of the mat if it causes knee discomfort.',
        breathing: 'Long, slow exhales to let the outer hip soften.',
    },
    {
        id: 'cat-cow',
        title: 'Cat-Cow',
        muscles: 'Spine Mobility & Upper Back',
        aliases: ['cat cow', 'cat-cow', 'cat camel', 'cat-camel'],
        setup: 'Start on hands and knees with wrists under shoulders and knees under hips.',
        tips: [
            'Inhale into Cow: softly drop your belly, lift your chest, and look slightly forward.',
            'Exhale into Cat: push the floor away, tuck your tailbone, and round your spine high.',
            'Move slowly through each vertebra in sync with your breath.',
        ],
        mistake: 'Rushing through reps or cranking the neck too far back.',
        breathing: 'Inhale into Cow, exhale into Cat.',
    },
    {
        id: 'childs-pose',
        title: "Child's Pose",
        muscles: 'Lower Back, Lats & Hips',
        aliases: ['childs pose', "child's pose", 'child pose'],
        setup: 'Kneel on the mat, bring big toes together, sink your hips toward your heels, and reach arms forward.',
        tips: [
            'Let your forehead rest softly toward the mat and relax your shoulders.',
            'Walk fingertips gently forward to lengthen your lats and upper back.',
            'Widen your knees slightly for extra comfort through the hips.',
        ],
        mistake: 'Holding tension in the shoulders or neck.',
        breathing: 'Deep belly and ribcage breaths, feeling your back expand.',
    },
    {
        id: 'quad-stretch',
        title: 'Quad Stretch',
        muscles: 'Quadriceps',
        aliases: ['quad stretch', 'standing quad stretch', 'quadriceps stretch'],
        setup: 'Stand tall (lightly hold a wall or chair for balance if helpful) and hold your ankle behind you.',
        tips: [
            'Keep your knees close together and pointing straight down toward the floor.',
            'Gently tuck your pelvis under to deepen the stretch through the front of the thigh.',
            'Stand tall without leaning forward.',
        ],
        mistake: 'Letting the bent knee flare out to the side or arching the lower back.',
        breathing: 'Calm, even breaths.',
    },
    {
        id: 'calf-stretch',
        title: 'Wall Calf Stretch',
        muscles: 'Calves & Achilles',
        aliases: ['calf stretch', 'wall calf stretch', 'standing calf stretch', 'soleus stretch'],
        setup: 'Place hands on a wall, step one foot back with the knee straight and heel pressed flat to the floor.',
        tips: [
            'Keep your back toes pointing straight toward the wall (not turned outward).',
            'Lean hips gently forward until you feel a steady stretch in your back calf.',
            'Bend the back knee slightly to target the deeper soleus muscle.',
        ],
        mistake: 'Letting the back heel lift off the floor.',
        breathing: 'Slow, steady exhales.',
    },
    {
        id: 'figure-four-stretch',
        title: 'Figure-4 Glute Stretch',
        muscles: 'Glutes & Piriformis',
        aliases: ['figure 4 stretch', 'figure-4 stretch', 'figure four stretch', 'glute stretch', 'piriformis stretch', 'supine glute stretch'],
        setup: 'Lie on your back with knees bent, cross one ankle over the opposite thigh, and clasp behind that thigh.',
        tips: [
            'Keep your head, shoulders, and lower back relaxed against the mat.',
            'Gently draw your bottom thigh toward your chest until you feel a deep glute stretch.',
            'Keep the crossed foot lightly flexed.',
        ],
        mistake: 'Lifting your head and straining your neck to reach your leg.',
        breathing: 'Slow, relaxing exhales.',
    },
];

export const EXERCISE_GUIDES: ExerciseGuide[] = RAW_GUIDES.map((entry) => ({
    ...entry,
    pose: EXERCISE_POSES[entry.id],
}));

const GUIDE_BY_ID = new Map<string, ExerciseGuide>(EXERCISE_GUIDES.map((g) => [g.id, g]));

const EQUIPMENT_PREFIXES = [
    'dumbbell',
    'dumbbells',
    'db',
    'kettlebell',
    'kettlebells',
    'kb',
    'barbell',
    'bb',
    'bodyweight',
    'bw',
    'weighted',
    'banded',
    'band',
    'cable',
    'smith machine',
    'machine',
    'alternating',
    'single arm',
    'one arm',
    'left',
    'right',
];

function normalizeName(raw: string): string {
    return raw
        .toLowerCase()
        .replace(/['’]/g, '')
        .replace(/[^a-z0-9]+/g, ' ')
        .trim();
}

function singularize(text: string): string {
    return text
        .split(' ')
        .map((w) => {
            if (w.length > 3 && w.endsWith('s') && !w.endsWith('ss')) {
                return w.slice(0, -1);
            }
            return w;
        })
        .join(' ');
}

function stripEquipmentPrefixes(normalized: string): string {
    let current = normalized;
    let changed = true;
    while (changed) {
        changed = false;
        for (const prefix of EQUIPMENT_PREFIXES) {
            if (current.startsWith(`${prefix} `)) {
                current = current.slice(prefix.length + 1).trim();
                changed = true;
            }
        }
    }
    return current;
}

export interface GuideMatchInput {
    name: string;
    type?: ExerciseType;
    laterality?: Laterality;
    default_weight_kg?: number;
}

/**
 * Deterministically resolve a built-in animated ExerciseGuide for a Momentum exercise.
 * Returns null for unrecognized/custom exercises so no Guide button is displayed.
 */
export function resolveExerciseGuide(input: GuideMatchInput | ExerciseSummary): ExerciseGuide | null {
    const raw = normalizeName(input.name ?? '');
    if (!raw) return null;

    const singular = singularize(raw);
    const stripped = singularize(stripEquipmentPrefixes(raw));

    // Context-aware Tibialis Raise routing:
    // Default to Kettlebell Tibialis Raise unless explicitly named "wall" or bodyweight bilateral wall variation.
    if (
        raw === 'tibialis raise' ||
        raw === 'tibialis raises' ||
        raw === 'tib raise' ||
        raw === 'tib raises' ||
        stripped === 'tibialis raise' ||
        stripped === 'tib raise'
    ) {
        if (raw.includes('wall') || raw.includes('standing')) {
            return GUIDE_BY_ID.get('wall-tibialis-raise') ?? null;
        }
        return GUIDE_BY_ID.get('kb-tibialis-raise') ?? null;
    }

    // Glute Bridge Hold vs Glute Bridge
    if (
        (stripped === 'glute bridge' || stripped === 'bridge') &&
        input.type === 'timed_hold'
    ) {
        return GUIDE_BY_ID.get('glute-bridge-hold') ?? null;
    }

    // 1. Exact alias match on raw or singularized name (preserves specific variants like "single leg rdl", "kb tibialis raise")
    for (const guide of EXERCISE_GUIDES) {
        for (const alias of guide.aliases) {
            const normAlias = singularize(normalizeName(alias));
            if (raw === normAlias || singular === normAlias) {
                return guide;
            }
        }
    }

    // 2. Exact alias match after stripping equipment/modifier prefixes (e.g. "DB Bulgarian Split Squats" -> "bulgarian split squat")
    if (stripped && stripped !== singular) {
        for (const guide of EXERCISE_GUIDES) {
            for (const alias of guide.aliases) {
                const normAlias = singularize(normalizeName(alias));
                if (stripped === normAlias) {
                    return guide;
                }
            }
        }
    }

    return null;
}
