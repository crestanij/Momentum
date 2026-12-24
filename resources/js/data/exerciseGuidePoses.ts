export type Point = [number, number];

export interface PosePoints {
    head: Point;
    neck: Point;
    sh: Point;
    waist: Point;
    hip: Point;
    fKnee: Point;
    fAnkle: Point;
    fToe: Point;
    bKnee: Point;
    bAnkle: Point;
    bToe: Point;
    fElbow: Point;
    fWrist: Point;
    bElbow: Point;
    bWrist: Point;
}

export interface PoseKeyframe {
    t: number;
    phase: string;
    p: PosePoints;
}

export type PropType = 'none' | 'bench' | 'tib-bench' | 'chair' | 'mat' | 'wall' | 'bar' | 'step';
export type EquipmentType = 'none' | 'dumbbell' | 'kettlebell-foot' | 'barbell' | 'kettlebell';

export interface ExercisePoseSpec {
    duration: number;
    prop: PropType;
    equip: EquipmentType;
    supine?: boolean;
    prone?: boolean;
    keyframes: PoseKeyframe[];
}

const STAND_BASE: PosePoints = {
    head: [164, 50],
    neck: [162, 63],
    sh: [160, 72],
    waist: [159, 98],
    hip: [158, 117],
    fKnee: [164, 152],
    fAnkle: [162, 187],
    fToe: [177, 190],
    bKnee: [159, 152],
    bAnkle: [157, 187],
    bToe: [172, 190],
    fElbow: [165, 98],
    fWrist: [171, 122],
    bElbow: [161, 98],
    bWrist: [167, 122],
};

function loopRep(start: PosePoints, peak: PosePoints, startPhase: string, downPhase: string, holdPhase: string, upPhase: string): PoseKeyframe[] {
    return [
        { t: 0, phase: startPhase, p: start },
        { t: 0.45, phase: downPhase, p: peak },
        { t: 0.58, phase: holdPhase, p: peak },
        { t: 1, phase: upPhase, p: start },
    ];
}

function loopHold(base: PosePoints, breath: PosePoints, p1: string, p2: string): PoseKeyframe[] {
    return [
        { t: 0, phase: p1, p: base },
        { t: 0.5, phase: p2, p: breath },
        { t: 1, phase: p1, p: base },
    ];
}

export const EXERCISE_POSES: Record<string, ExercisePoseSpec> = {
    // 1. Bulgarian Split Squat
    'bulgarian-split-squat': {
        duration: 3200,
        prop: 'bench',
        equip: 'dumbbell',
        keyframes: loopRep(
            {
                head: [176, 52], neck: [174, 65], sh: [172, 73], waist: [167, 100], hip: [163, 118],
                fKnee: [188, 151], fAnkle: [194, 187], fToe: [209, 190],
                bKnee: [143, 152], bAnkle: [108, 144], bToe: [95, 146],
                fElbow: [174, 100], fWrist: [176, 124],
                bElbow: [165, 100], bWrist: [167, 124],
            },
            {
                head: [178, 83], neck: [174, 96], sh: [170, 103], waist: [161, 129], hip: [153, 147],
                fKnee: [197, 150], fAnkle: [194, 187], fToe: [209, 190],
                bKnee: [143, 181], bAnkle: [108, 144], bToe: [95, 146],
                fElbow: [172, 129], fWrist: [174, 153],
                bElbow: [162, 129], bWrist: [164, 153],
            },
            'Tall stance · brace core',
            'Lower down · knee tracks toes',
            'Pause at bottom · chest proud',
            'Drive up through front foot',
        ),
    },

    // 2. Kettlebell Tibialis Raise
    'kb-tibialis-raise': {
        duration: 2600,
        prop: 'tib-bench',
        equip: 'kettlebell-foot',
        keyframes: loopRep(
            {
                head: [104, 52], neck: [101, 65], sh: [98, 74], waist: [104, 103], hip: [109, 124],
                fKnee: [158, 125], fAnkle: [205, 127], fToe: [221, 141],
                bKnee: [155, 130], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [85, 101], fWrist: [78, 129],
                bElbow: [80, 101], bWrist: [74, 129],
            },
            {
                head: [104, 52], neck: [101, 65], sh: [98, 74], waist: [104, 103], hip: [109, 124],
                fKnee: [158, 125], fAnkle: [205, 127], fToe: [210, 107],
                bKnee: [155, 130], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [85, 101], fWrist: [78, 129],
                bElbow: [80, 101], bWrist: [74, 129],
            },
            'Point foot down · full stretch',
            'Pull toes up toward shin',
            'Squeeze shin at top',
            'Lower kettlebell smoothly',
        ),
    },

    // 3. Wall Tibialis Raise
    'wall-tibialis-raise': {
        duration: 2400,
        prop: 'wall',
        equip: 'none',
        keyframes: loopRep(
            {
                head: [118, 56], neck: [116, 69], sh: [114, 77], waist: [114, 102], hip: [115, 121],
                fKnee: [148, 154], fAnkle: [176, 187], fToe: [193, 190],
                bKnee: [144, 154], bAnkle: [172, 187], bToe: [189, 190],
                fElbow: [119, 102], fWrist: [124, 125],
                bElbow: [114, 102], bWrist: [119, 125],
            },
            {
                head: [118, 56], neck: [116, 69], sh: [114, 77], waist: [114, 102], hip: [115, 121],
                fKnee: [148, 154], fAnkle: [176, 187], fToe: [188, 172],
                bKnee: [144, 154], bAnkle: [172, 187], bToe: [184, 172],
                fElbow: [119, 102], fWrist: [124, 125],
                bElbow: [114, 102], bWrist: [119, 125],
            },
            'Feet flat · knees straight',
            'Pull toes up toward shins',
            'Squeeze shins at top',
            'Lower toes with control',
        ),
    },

    // 4. RDL
    rdl: {
        duration: 3400,
        prop: 'none',
        equip: 'dumbbell',
        keyframes: loopRep(
            STAND_BASE,
            {
                head: [197, 94], neck: [183, 99], sh: [175, 103], waist: [148, 111], hip: [128, 117],
                fKnee: [161, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [156, 152], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [177, 129], fWrist: [176, 154],
                bElbow: [172, 129], bWrist: [171, 154],
            },
            'Stand tall · soft knees',
            'Push hips back · flat spine',
            'Feel hamstring stretch',
            'Drive hips forward to stand',
        ),
    },

    // 5. Single Leg RDL
    'single-leg-rdl': {
        duration: 3600,
        prop: 'none',
        equip: 'dumbbell',
        keyframes: loopRep(
            {
                head: [170, 50], neck: [168, 63], sh: [166, 72], waist: [165, 98], hip: [164, 117],
                fKnee: [171, 152], fAnkle: [168, 187], fToe: [183, 190],
                bKnee: [156, 152], bAnkle: [148, 182], bToe: [159, 187],
                fElbow: [170, 98], fWrist: [173, 122],
                bElbow: [163, 98], bWrist: [166, 122],
            },
            {
                head: [218, 108], neck: [204, 110], sh: [196, 111], waist: [168, 114], hip: [148, 116],
                fKnee: [169, 151], fAnkle: [168, 187], fToe: [183, 190],
                bKnee: [110, 113], bAnkle: [73, 110], bToe: [71, 122],
                fElbow: [196, 137], fWrist: [195, 162],
                bElbow: [191, 136], bWrist: [190, 160],
            },
            'Balance tall · soft standing knee',
            'Hinge into T-shape · hips square',
            'Hold balance · straight line',
            'Pull hips through to stand',
        ),
    },

    // 6. Forearm Plank
    plank: {
        duration: 2800,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopHold(
            {
                head: [248, 144], neck: [233, 148], sh: [224, 152], waist: [192, 158], hip: [168, 163],
                fKnee: [126, 173], fAnkle: [86, 183], fToe: [83, 190],
                bKnee: [128, 175], bAnkle: [89, 184], bToe: [86, 190],
                fElbow: [224, 185], fWrist: [249, 185],
                bElbow: [229, 185], bWrist: [253, 185],
            },
            {
                head: [248, 142.5], neck: [233, 146.5], sh: [224, 150.5], waist: [192, 156], hip: [168, 161],
                fKnee: [126, 172], fAnkle: [86, 183], fToe: [83, 190],
                bKnee: [128, 174], bAnkle: [89, 184], bToe: [86, 190],
                fElbow: [224, 185], fWrist: [249, 185],
                bElbow: [229, 185], bWrist: [253, 185],
            },
            'Brace core · straight line',
            'Steady exhale · squeeze glutes',
        ),
    },

    // 7. Glute Bridge
    'glute-bridge': {
        duration: 2800,
        prop: 'mat',
        equip: 'none',
        supine: true,
        keyframes: loopRep(
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 183], hip: [161, 184],
                fKnee: [194, 146], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [190, 148], bAnkle: [200, 187], bToe: [215, 190],
                fElbow: [135, 185], fWrist: [162, 185],
                bElbow: [132, 185], bWrist: [158, 185],
            },
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 168], hip: [160, 156],
                fKnee: [198, 141], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [194, 143], bAnkle: [200, 187], bToe: [215, 190],
                fElbow: [135, 185], fWrist: [162, 185],
                bElbow: [132, 185], bWrist: [158, 185],
            },
            'Start flat · feet close to hips',
            'Drive hips up · squeeze glutes',
            'Pause · shoulder-to-knee line',
            'Lower hips smoothly',
        ),
    },

    // 8. Hamstring Bridge
    'hamstring-bridge': {
        duration: 3000,
        prop: 'mat',
        equip: 'none',
        supine: true,
        keyframes: loopRep(
            {
                head: [74, 177], neck: [89, 180], sh: [98, 182], waist: [126, 183], hip: [149, 184],
                fKnee: [192, 160], fAnkle: [232, 187], fToe: [242, 174],
                bKnee: [188, 162], bAnkle: [228, 187], bToe: [238, 174],
                fElbow: [124, 185], fWrist: [150, 185],
                bElbow: [121, 185], bWrist: [146, 185],
            },
            {
                head: [74, 177], neck: [89, 180], sh: [98, 182], waist: [126, 170], hip: [148, 159],
                fKnee: [194, 151], fAnkle: [232, 187], fToe: [242, 174],
                bKnee: [190, 153], bAnkle: [228, 187], bToe: [238, 174],
                fElbow: [124, 185], fWrist: [150, 185],
                bElbow: [121, 185], bWrist: [146, 185],
            },
            'Heels out further · toes lifted',
            'Dig heels in · lift hips',
            'Squeeze hamstrings · pull heels back',
            'Lower with control',
        ),
    },

    // 9. Chair Squat
    'chair-squat': {
        duration: 3200,
        prop: 'chair',
        equip: 'none',
        keyframes: loopRep(
            {
                head: [176, 50], neck: [174, 63], sh: [172, 72], waist: [171, 98], hip: [170, 117],
                fKnee: [175, 152], fAnkle: [174, 187], fToe: [189, 190],
                bKnee: [170, 152], bAnkle: [169, 187], bToe: [184, 190],
                fElbow: [174, 98], fWrist: [178, 122],
                bElbow: [169, 98], bWrist: [173, 122],
            },
            {
                head: [156, 84], neck: [151, 97], sh: [146, 104], waist: [137, 129], hip: [130, 144],
                fKnee: [175, 148], fAnkle: [174, 187], fToe: [189, 190],
                bKnee: [170, 148], bAnkle: [169, 187], bToe: [184, 190],
                fElbow: [173, 111], fWrist: [200, 109],
                bElbow: [168, 111], bWrist: [195, 109],
            },
            'Stand tall in front of chair',
            'Sit hips back · controlled tap',
            'Light tap · stay braced',
            'Stand strong through midfoot',
        ),
    },

    // 10. Squat (Bodyweight / Back Squat)
    squat: {
        duration: 3200,
        prop: 'none',
        equip: 'none',
        keyframes: loopRep(
            STAND_BASE,
            {
                head: [156, 88], neck: [151, 100], sh: [146, 107], waist: [136, 132], hip: [128, 149],
                fKnee: [176, 149], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [171, 149], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [174, 113], fWrist: [202, 110],
                bElbow: [169, 113], bWrist: [197, 110],
            },
            'Feet shoulder-width · brace core',
            'Sit back & down · chest proud',
            'Parallel depth · knees track toes',
            'Drive through midfoot to stand',
        ),
    },

    // 11. Goblet Squat
    'goblet-squat': {
        duration: 3200,
        prop: 'none',
        equip: 'dumbbell',
        keyframes: loopRep(
            {
                ...STAND_BASE,
                fElbow: [168, 98], fWrist: [181, 84],
                bElbow: [164, 98], bWrist: [177, 84],
            },
            {
                head: [159, 88], neck: [154, 100], sh: [149, 107], waist: [139, 132], hip: [131, 149],
                fKnee: [176, 149], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [171, 149], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [164, 130], fWrist: [177, 115],
                bElbow: [160, 130], bWrist: [173, 115],
            },
            'Hold weight tight to chest',
            'Drop elbows between knees',
            'Upright chest · full depth',
            'Drive up tall through heels',
        ),
    },

    // 12. Lunge / Reverse Lunge / Split Squat
    lunge: {
        duration: 3200,
        prop: 'none',
        equip: 'none',
        keyframes: loopRep(
            {
                head: [172, 52], neck: [170, 65], sh: [168, 73], waist: [165, 100], hip: [163, 118],
                fKnee: [185, 152], fAnkle: [192, 187], fToe: [207, 190],
                bKnee: [146, 154], bAnkle: [122, 185], bToe: [130, 190],
                fElbow: [166, 99], fWrist: [170, 121],
                bElbow: [161, 99], bWrist: [165, 121],
            },
            {
                head: [170, 82], neck: [167, 95], sh: [164, 102], waist: [159, 129], hip: [156, 147],
                fKnee: [195, 149], fAnkle: [192, 187], fToe: [207, 190],
                bKnee: [146, 184], bAnkle: [115, 185], bToe: [121, 190],
                fElbow: [164, 128], fWrist: [174, 148],
                bElbow: [159, 128], bWrist: [169, 148],
            },
            'Tall split stance · hips square',
            'Drop back knee softly toward floor',
            '90° both knees · torso tall',
            'Press through front foot to rise',
        ),
    },

    // 13. Hip Thrust
    'hip-thrust': {
        duration: 3000,
        prop: 'bench',
        equip: 'none',
        supine: true,
        keyframes: loopRep(
            {
                head: [96, 122], neck: [108, 132], sh: [116, 142], waist: [140, 162], hip: [156, 176],
                fKnee: [196, 148], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [192, 150], bAnkle: [200, 187], bToe: [215, 190],
                fElbow: [134, 162], fWrist: [154, 172],
                bElbow: [130, 162], bWrist: [150, 172],
            },
            {
                head: [100, 126], neck: [110, 134], sh: [118, 142], waist: [144, 142], hip: [164, 142],
                fKnee: [202, 142], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [198, 144], bAnkle: [200, 187], bToe: [215, 190],
                fElbow: [138, 145], fWrist: [160, 144],
                bElbow: [134, 145], bWrist: [156, 144],
            },
            'Upper back on bench · chin tucked',
            'Drive hips up · vertical shins',
            'Full lockout · squeeze glutes',
            'Lower hips with control',
        ),
    },

    // 14. Calf Raise
    'calf-raise': {
        duration: 2400,
        prop: 'none',
        equip: 'none',
        keyframes: loopRep(
            STAND_BASE,
            {
                head: [164, 38], neck: [162, 51], sh: [160, 60], waist: [159, 86], hip: [158, 105],
                fKnee: [164, 140], fAnkle: [164, 175], fToe: [177, 190],
                bKnee: [159, 140], bAnkle: [159, 175], bToe: [172, 190],
                fElbow: [165, 86], fWrist: [171, 110],
                bElbow: [161, 86], bWrist: [167, 110],
            },
            'Stand tall · heels grounded',
            'Press high onto balls of feet',
            'Pause & squeeze calves',
            'Lower heels slowly',
        ),
    },

    // 15. Step-Up
    'step-up': {
        duration: 3200,
        prop: 'step',
        equip: 'none',
        keyframes: loopRep(
            {
                head: [152, 56], neck: [150, 69], sh: [148, 77], waist: [145, 102], hip: [142, 120],
                fKnee: [176, 128], fAnkle: [182, 160], fToe: [196, 162],
                bKnee: [144, 154], bAnkle: [136, 187], bToe: [151, 190],
                fElbow: [150, 103], fWrist: [158, 125],
                bElbow: [144, 103], bWrist: [152, 125],
            },
            {
                head: [184, 28], neck: [182, 41], sh: [180, 49], waist: [179, 75], hip: [178, 94],
                fKnee: [183, 126], fAnkle: [182, 160], fToe: [196, 162],
                bKnee: [174, 126], bAnkle: [172, 158], bToe: [184, 161],
                fElbow: [182, 76], fWrist: [186, 98],
                bElbow: [177, 76], bWrist: [181, 98],
            },
            'Whole foot planted on box',
            'Drive up through top foot',
            'Stand tall at top',
            'Lower back down with control',
        ),
    },

    // 16. Deadlift
    deadlift: {
        duration: 3400,
        prop: 'none',
        equip: 'barbell',
        keyframes: loopRep(
            {
                head: [192, 100], neck: [179, 107], sh: [172, 111], waist: [148, 123], hip: [130, 134],
                fKnee: [168, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [163, 152], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [174, 139], fWrist: [174, 167],
                bElbow: [169, 139], bWrist: [169, 167],
            },
            STAND_BASE,
            'Set flat back · bar over midfoot',
            'Push floor away · hips & chest rise',
            'Stand tall · squeeze glutes',
            'Hinge hips back to lower',
        ),
    },

    // 17. Kettlebell Swing
    'kettlebell-swing': {
        duration: 2400,
        prop: 'none',
        equip: 'kettlebell',
        keyframes: loopRep(
            {
                head: [192, 92], neck: [179, 98], sh: [172, 103], waist: [147, 113], hip: [128, 121],
                fKnee: [163, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [158, 152], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [158, 126], fWrist: [142, 144],
                bElbow: [153, 126], bWrist: [137, 144],
            },
            {
                head: [164, 50], neck: [162, 63], sh: [160, 72], waist: [159, 98], hip: [158, 117],
                fKnee: [164, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [159, 152], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [188, 76], fWrist: [214, 78],
                bElbow: [184, 76], bWrist: [210, 78],
            },
            'Hike bell back · flat spine',
            'Snap hips forward explosively',
            'Float bell to chest height',
            'Hinge late as bell drops',
        ),
    },

    // 18. Push-Up
    'push-up': {
        duration: 2800,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopRep(
            {
                head: [246, 126], neck: [232, 132], sh: [223, 136], waist: [190, 148], hip: [166, 156],
                fKnee: [126, 170], fAnkle: [86, 183], fToe: [83, 190],
                bKnee: [128, 172], bAnkle: [89, 184], bToe: [86, 190],
                fElbow: [223, 161], fWrist: [223, 188],
                bElbow: [228, 161], bWrist: [228, 188],
            },
            {
                head: [246, 158], neck: [232, 163], sh: [223, 167], waist: [190, 172], hip: [166, 175],
                fKnee: [126, 180], fAnkle: [86, 184], fToe: [83, 190],
                bKnee: [128, 181], bAnkle: [89, 185], bToe: [86, 190],
                fElbow: [204, 171], fWrist: [223, 188],
                bElbow: [209, 171], bWrist: [228, 188],
            },
            'High plank · straight body',
            'Lower chest with elbows at 45°',
            'Hover just above mat',
            'Press away cleanly',
        ),
    },

    // 19. Incline Push-Up
    'incline-push-up': {
        duration: 2800,
        prop: 'bench',
        equip: 'none',
        prone: true,
        keyframes: loopRep(
            {
                head: [110, 92], neck: [120, 102], sh: [126, 108], waist: [152, 132], hip: [172, 148],
                fKnee: [202, 168], fAnkle: [232, 185], fToe: [235, 190],
                bKnee: [205, 170], bAnkle: [235, 186], bToe: [238, 190],
                fElbow: [116, 128], fWrist: [106, 146],
                bElbow: [112, 128], bWrist: [102, 146],
            },
            {
                head: [96, 114], neck: [108, 122], sh: [114, 128], waist: [146, 146], hip: [168, 158],
                fKnee: [200, 173], fAnkle: [232, 185], fToe: [235, 190],
                bKnee: [203, 174], bAnkle: [235, 186], bToe: [238, 190],
                fElbow: [124, 134], fWrist: [106, 146],
                bElbow: [120, 134], bWrist: [102, 146],
            },
            'Hands on bench · core braced',
            'Lower chest toward edge',
            'Elbows tucked · straight line',
            'Press back to lockout',
        ),
    },

    // 20. Bench Press / Dumbbell Chest Press
    'bench-press': {
        duration: 3000,
        prop: 'tib-bench',
        equip: 'dumbbell',
        supine: true,
        keyframes: loopRep(
            {
                head: [84, 123], neck: [98, 125], sh: [108, 127], waist: [136, 127], hip: [158, 127],
                fKnee: [194, 136], fAnkle: [196, 187], fToe: [210, 190],
                bKnee: [190, 138], bAnkle: [192, 187], bToe: [206, 190],
                fElbow: [110, 102], fWrist: [112, 76],
                bElbow: [106, 102], bWrist: [108, 76],
            },
            {
                head: [84, 123], neck: [98, 125], sh: [108, 127], waist: [136, 127], hip: [158, 127],
                fKnee: [194, 136], fAnkle: [196, 187], fToe: [210, 190],
                bKnee: [190, 138], bAnkle: [192, 187], bToe: [206, 190],
                fElbow: [110, 135], fWrist: [112, 109],
                bElbow: [106, 135], bWrist: [108, 109],
            },
            'Shoulders pinned · feet flat',
            'Lower weights to chest level',
            'Forearms vertical · control',
            'Press straight up smoothly',
        ),
    },

    // 21. Dumbbell Row / Bent-Over Row
    'dumbbell-row': {
        duration: 2800,
        prop: 'none',
        equip: 'dumbbell',
        keyframes: loopRep(
            {
                head: [196, 86], neck: [182, 92], sh: [174, 96], waist: [148, 108], hip: [130, 117],
                fKnee: [162, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [157, 152], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [176, 124], fWrist: [176, 150],
                bElbow: [171, 124], bWrist: [171, 150],
            },
            {
                head: [196, 86], neck: [182, 92], sh: [174, 96], waist: [148, 108], hip: [130, 117],
                fKnee: [162, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [157, 152], bAnkle: [157, 187], bToe: [172, 190],
                fElbow: [152, 96], fWrist: [156, 121],
                bElbow: [148, 96], bWrist: [152, 121],
            },
            'Flat hinged back · arms long',
            'Pull elbow toward hip',
            'Squeeze shoulder blade back',
            'Lower smoothly to full hang',
        ),
    },

    // 22. Overhead Press
    'overhead-press': {
        duration: 3000,
        prop: 'none',
        equip: 'dumbbell',
        keyframes: loopRep(
            {
                ...STAND_BASE,
                fElbow: [164, 94], fWrist: [168, 69],
                bElbow: [159, 94], bWrist: [163, 69],
            },
            {
                ...STAND_BASE,
                fElbow: [162, 46], fWrist: [162, 22],
                bElbow: [158, 46], bWrist: [158, 22],
            },
            'Weights at shoulders · brace core',
            'Press straight overhead',
            'Lock out · ribs stacked over hips',
            'Lower with control to shoulders',
        ),
    },

    // 23. Lateral Raise
    'lateral-raise': {
        duration: 2800,
        prop: 'none',
        equip: 'dumbbell',
        keyframes: loopRep(
            STAND_BASE,
            {
                ...STAND_BASE,
                fElbow: [184, 74], fWrist: [208, 76],
                bElbow: [180, 74], bWrist: [204, 76],
            },
            'Soft elbows · tall posture',
            'Raise arms to shoulder height',
            'Brief pause · shoulders down',
            'Lower slowly with control',
        ),
    },

    // 24. Bicep Curl
    'bicep-curl': {
        duration: 2600,
        prop: 'none',
        equip: 'dumbbell',
        keyframes: loopRep(
            STAND_BASE,
            {
                ...STAND_BASE,
                fElbow: [164, 98], fWrist: [178, 78],
                bElbow: [160, 98], bWrist: [174, 78],
            },
            'Elbows tucked by sides',
            'Curl weights smoothly up',
            'Squeeze biceps at top',
            'Lower all the way down slowly',
        ),
    },

    // 25. Tricep Dip / Bench Dip
    'tricep-dip': {
        duration: 2800,
        prop: 'bench',
        equip: 'none',
        keyframes: loopRep(
            {
                head: [134, 76], neck: [132, 89], sh: [130, 98], waist: [134, 122], hip: [138, 138],
                fKnee: [176, 152], fAnkle: [208, 186], fToe: [216, 176],
                bKnee: [172, 154], bAnkle: [204, 186], bToe: [212, 176],
                fElbow: [118, 122], fWrist: [114, 146],
                bElbow: [114, 122], bWrist: [110, 146],
            },
            {
                head: [136, 102], neck: [134, 115], sh: [132, 124], waist: [135, 146], hip: [138, 162],
                fKnee: [176, 156], fAnkle: [208, 186], fToe: [216, 176],
                bKnee: [172, 158], bAnkle: [204, 186], bToe: [212, 176],
                fElbow: [106, 128], fWrist: [114, 146],
                bElbow: [102, 128], bWrist: [110, 146],
            },
            'Hands on bench · hips close',
            'Bend elbows straight back',
            '90° elbows · shoulders down',
            'Press back up through palms',
        ),
    },

    // 26. Pull-Up / Chin-Up
    'pull-up': {
        duration: 3200,
        prop: 'bar',
        equip: 'none',
        keyframes: loopRep(
            {
                head: [160, 74], neck: [160, 86], sh: [160, 94], waist: [160, 118], hip: [160, 136],
                fKnee: [162, 164], fAnkle: [154, 186], fToe: [164, 189],
                bKnee: [158, 164], bAnkle: [150, 186], bToe: [160, 189],
                fElbow: [162, 64], fWrist: [162, 36],
                bElbow: [158, 64], bWrist: [158, 36],
            },
            {
                head: [160, 32], neck: [160, 44], sh: [160, 52], waist: [160, 76], hip: [160, 94],
                fKnee: [164, 124], fAnkle: [154, 152], fToe: [164, 156],
                bKnee: [160, 124], bAnkle: [150, 152], bToe: [160, 156],
                fElbow: [168, 72], fWrist: [162, 36],
                bElbow: [164, 72], bWrist: [158, 36],
            },
            'Active hang · shoulders engaged',
            'Drive elbows down to ribs',
            'Chin clears bar · chest proud',
            'Lower smoothly to full hang',
        ),
    },

    // 27. Crunch
    crunch: {
        duration: 2600,
        prop: 'mat',
        equip: 'none',
        supine: true,
        keyframes: loopRep(
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 183], hip: [161, 184],
                fKnee: [194, 146], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [190, 148], bAnkle: [200, 187], bToe: [215, 190],
                fElbow: [108, 166], fWrist: [92, 168],
                bElbow: [104, 166], bWrist: [88, 168],
            },
            {
                head: [110, 142], neck: [118, 154], sh: [122, 162], waist: [142, 178], hip: [161, 184],
                fKnee: [194, 146], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [190, 148], bAnkle: [200, 187], bToe: [215, 190],
                fElbow: [132, 152], fWrist: [116, 142],
                bElbow: [128, 152], bWrist: [112, 142],
            },
            'Lower back pressed into mat',
            'Curl shoulder blades off floor',
            'Exhale & squeeze abs',
            'Lower with control',
        ),
    },

    // 28. Dead Bug
    'dead-bug': {
        duration: 3200,
        prop: 'mat',
        equip: 'none',
        supine: true,
        keyframes: loopRep(
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 183], hip: [161, 184],
                fKnee: [162, 148], fAnkle: [198, 148], fToe: [204, 136],
                bKnee: [158, 149], bAnkle: [194, 149], bToe: [200, 137],
                fElbow: [112, 156], fWrist: [114, 132],
                bElbow: [108, 156], bWrist: [110, 132],
            },
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 183], hip: [161, 184],
                fKnee: [198, 178], fAnkle: [236, 178], fToe: [240, 166],
                bKnee: [158, 149], bAnkle: [194, 149], bToe: [200, 137],
                fElbow: [86, 174], fWrist: [62, 178],
                bElbow: [108, 156], bWrist: [110, 132],
            },
            'Tabletop legs · low back flat',
            'Extend opposite arm & leg',
            'Hold · keep ribs down',
            'Return cleanly to tabletop',
        ),
    },

    // 29. Bird-Dog
    'bird-dog': {
        duration: 3200,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopRep(
            {
                head: [228, 130], neck: [215, 136], sh: [206, 140], waist: [176, 142], hip: [154, 142],
                fKnee: [154, 184], fAnkle: [118, 186], fToe: [112, 190],
                bKnee: [150, 184], bAnkle: [114, 186], bToe: [108, 190],
                fElbow: [206, 164], fWrist: [206, 188],
                bElbow: [202, 164], bWrist: [202, 188],
            },
            {
                head: [228, 130], neck: [215, 136], sh: [206, 140], waist: [176, 142], hip: [154, 142],
                fKnee: [116, 142], fAnkle: [80, 142], fToe: [78, 154],
                bKnee: [150, 184], bAnkle: [114, 186], bToe: [108, 190],
                fElbow: [232, 138], fWrist: [258, 136],
                bElbow: [202, 164], bWrist: [202, 188],
            },
            'Hands under shoulders · knees under hips',
            'Reach opposite arm & leg long',
            'Pause · keep hips level',
            'Return smoothly without swaying',
        ),
    },

    // 30. Mountain Climber
    'mountain-climber': {
        duration: 1800,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopRep(
            {
                head: [246, 126], neck: [232, 132], sh: [223, 136], waist: [190, 148], hip: [166, 156],
                fKnee: [126, 170], fAnkle: [86, 183], fToe: [83, 190],
                bKnee: [188, 164], bAnkle: [162, 184], bToe: [166, 190],
                fElbow: [223, 161], fWrist: [223, 188],
                bElbow: [228, 161], bWrist: [228, 188],
            },
            {
                head: [246, 126], neck: [232, 132], sh: [223, 136], waist: [190, 148], hip: [166, 156],
                fKnee: [192, 162], fAnkle: [166, 184], fToe: [170, 190],
                bKnee: [128, 172], bAnkle: [89, 184], bToe: [86, 190],
                fElbow: [223, 161], fWrist: [223, 188],
                bElbow: [228, 161], bWrist: [228, 188],
            },
            'Strong high plank · shoulders stacked',
            'Drive knee smoothly toward chest',
            'Keep hips steady & low',
            'Switch legs with rhythm',
        ),
    },

    // 31. High Plank
    'high-plank': {
        duration: 2800,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopHold(
            {
                head: [246, 126], neck: [232, 132], sh: [223, 136], waist: [190, 148], hip: [166, 156],
                fKnee: [126, 170], fAnkle: [86, 183], fToe: [83, 190],
                bKnee: [128, 172], bAnkle: [89, 184], bToe: [86, 190],
                fElbow: [223, 161], fWrist: [223, 188],
                bElbow: [228, 161], bWrist: [228, 188],
            },
            {
                head: [246, 124.5], neck: [232, 130.5], sh: [223, 134.5], waist: [190, 146], hip: [166, 154],
                fKnee: [126, 169], fAnkle: [86, 183], fToe: [83, 190],
                bKnee: [128, 171], bAnkle: [89, 184], bToe: [86, 190],
                fElbow: [223, 161], fWrist: [223, 188],
                bElbow: [228, 161], bWrist: [228, 188],
            },
            'Wrists under shoulders · brace core',
            'Push floor away · breathe steadily',
        ),
    },

    // 32. Side Plank
    'side-plank': {
        duration: 2800,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopHold(
            {
                head: [244, 130], neck: [230, 136], sh: [222, 140], waist: [190, 152], hip: [168, 160],
                fKnee: [128, 172], fAnkle: [88, 184], fToe: [84, 190],
                bKnee: [128, 174], bAnkle: [88, 186], bToe: [84, 190],
                fElbow: [222, 114], fWrist: [222, 88],
                bElbow: [222, 185], bWrist: [246, 185],
            },
            {
                head: [244, 128.5], neck: [230, 134.5], sh: [222, 138.5], waist: [190, 150], hip: [168, 158],
                fKnee: [128, 171], fAnkle: [88, 184], fToe: [84, 190],
                bKnee: [128, 173], bAnkle: [88, 186], bToe: [84, 190],
                fElbow: [222, 112], fWrist: [222, 86],
                bElbow: [222, 185], bWrist: [246, 185],
            },
            'Elbow under shoulder · lift bottom hip',
            'Hold straight line · breathe steadily',
        ),
    },

    // 33. Wall Sit
    'wall-sit': {
        duration: 2800,
        prop: 'wall',
        equip: 'none',
        keyframes: loopHold(
            {
                head: [115, 84], neck: [114, 97], sh: [114, 105], waist: [114, 130], hip: [115, 147],
                fKnee: [158, 148], fAnkle: [158, 187], fToe: [173, 190],
                bKnee: [154, 148], bAnkle: [154, 187], bToe: [169, 190],
                fElbow: [118, 130], fWrist: [128, 148],
                bElbow: [114, 130], bWrist: [124, 148],
            },
            {
                head: [115, 83], neck: [114, 96], sh: [114, 104], waist: [114, 129], hip: [115, 147],
                fKnee: [158, 148], fAnkle: [158, 187], fToe: [173, 190],
                bKnee: [154, 148], bAnkle: [154, 187], bToe: [169, 190],
                fElbow: [118, 130], fWrist: [128, 148],
                bElbow: [114, 130], bWrist: [124, 148],
            },
            'Back flat on wall · thighs parallel',
            'Press through heels · steady breathing',
        ),
    },

    // 34. Hollow Body Hold
    'hollow-body-hold': {
        duration: 2800,
        prop: 'mat',
        equip: 'none',
        supine: true,
        keyframes: loopHold(
            {
                head: [104, 158], neck: [116, 166], sh: [124, 172], waist: [148, 182], hip: [168, 183],
                fKnee: [204, 174], fAnkle: [240, 162], fToe: [252, 158],
                bKnee: [200, 176], bAnkle: [236, 164], bToe: [248, 160],
                fElbow: [96, 156], fWrist: [72, 148],
                bElbow: [92, 156], bWrist: [68, 148],
            },
            {
                head: [104, 156.5], neck: [116, 165], sh: [124, 171], waist: [148, 182], hip: [168, 183],
                fKnee: [204, 173], fAnkle: [240, 160], fToe: [252, 156],
                bKnee: [200, 175], bAnkle: [236, 162], bToe: [248, 158],
                fElbow: [96, 155], fWrist: [72, 147],
                bElbow: [92, 155], bWrist: [68, 147],
            },
            'Glue lower back to mat',
            'Reach long · breathe into brace',
        ),
    },

    // 35. Dead Hang
    'dead-hang': {
        duration: 3000,
        prop: 'bar',
        equip: 'none',
        keyframes: loopHold(
            {
                head: [160, 74], neck: [160, 86], sh: [160, 94], waist: [160, 118], hip: [160, 136],
                fKnee: [162, 164], fAnkle: [160, 188], fToe: [172, 190],
                bKnee: [158, 164], bAnkle: [156, 188], bToe: [168, 190],
                fElbow: [162, 64], fWrist: [162, 36],
                bElbow: [158, 64], bWrist: [158, 36],
            },
            {
                head: [160, 72], neck: [160, 84], sh: [160, 92], waist: [160, 116], hip: [160, 134],
                fKnee: [162, 162], fAnkle: [160, 186], fToe: [172, 188],
                bKnee: [158, 162], bAnkle: [156, 186], bToe: [168, 188],
                fElbow: [162, 63], fWrist: [162, 36],
                bElbow: [158, 63], bWrist: [158, 36],
            },
            'Full grip · let spine decompress',
            'Relax lats · slow nasal breaths',
        ),
    },

    // 36. Glute Bridge Hold
    'glute-bridge-hold': {
        duration: 2800,
        prop: 'mat',
        equip: 'none',
        supine: true,
        keyframes: loopHold(
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 168], hip: [160, 156],
                fKnee: [198, 141], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [194, 143], bAnkle: [200, 187], bToe: [215, 190],
                fElbow: [135, 185], fWrist: [162, 185],
                bElbow: [132, 185], bWrist: [158, 185],
            },
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 167], hip: [160, 154.5],
                fKnee: [198, 141], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [194, 143], bAnkle: [200, 187], bToe: [215, 190],
                fElbow: [135, 185], fWrist: [162, 185],
                bElbow: [132, 185], bWrist: [158, 185],
            },
            'Hold top lockout · glutes tight',
            'Keep ribs down · steady breaths',
        ),
    },

    // 37. Single-Leg Balance
    'single-leg-balance': {
        duration: 3000,
        prop: 'none',
        equip: 'none',
        keyframes: loopHold(
            {
                head: [164, 50], neck: [162, 63], sh: [160, 72], waist: [159, 98], hip: [158, 117],
                fKnee: [163, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [192, 118], bAnkle: [190, 154], bToe: [202, 158],
                fElbow: [164, 98], fWrist: [174, 118],
                bElbow: [156, 98], bWrist: [148, 118],
            },
            {
                head: [164, 49], neck: [162, 62], sh: [160, 71], waist: [159, 97], hip: [158, 116],
                fKnee: [163, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [193, 116], bAnkle: [191, 152], bToe: [203, 156],
                fElbow: [164, 97], fWrist: [174, 117],
                bElbow: [156, 97], bWrist: [148, 117],
            },
            'Root big toe & heel · tall posture',
            'Soft eyes ahead · hips level',
        ),
    },

    // 38. Hip Flexor Stretch
    'hip-flexor-stretch': {
        duration: 3400,
        prop: 'mat',
        equip: 'none',
        keyframes: loopHold(
            {
                head: [176, 80], neck: [174, 93], sh: [172, 101], waist: [170, 126], hip: [168, 144],
                fKnee: [204, 148], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [134, 184], bAnkle: [98, 186], bToe: [90, 189],
                fElbow: [174, 125], fWrist: [170, 144],
                bElbow: [168, 125], bWrist: [164, 144],
            },
            {
                head: [182, 81], neck: [180, 94], sh: [178, 102], waist: [176, 127], hip: [174, 145],
                fKnee: [208, 148], fAnkle: [204, 187], fToe: [219, 190],
                bKnee: [134, 184], bAnkle: [98, 186], bToe: [90, 189],
                fElbow: [180, 126], fWrist: [176, 145],
                bElbow: [174, 126], bWrist: [170, 145],
            },
            'Tuck tailbone · squeeze back glute',
            'Ease gently forward · breathe slowly',
        ),
    },

    // 39. Hamstring Stretch
    'hamstring-stretch': {
        duration: 3400,
        prop: 'mat',
        equip: 'none',
        keyframes: loopHold(
            {
                head: [142, 118], neck: [133, 129], sh: [128, 136], waist: [112, 160], hip: [102, 178],
                fKnee: [148, 182], fAnkle: [192, 184], fToe: [196, 171],
                bKnee: [134, 185], bAnkle: [116, 186], bToe: [122, 189],
                fElbow: [154, 148], fWrist: [178, 162],
                bElbow: [148, 148], bWrist: [172, 162],
            },
            {
                head: [150, 124], neck: [140, 133], sh: [134, 140], waist: [116, 162], hip: [102, 178],
                fKnee: [148, 182], fAnkle: [192, 184], fToe: [196, 171],
                bKnee: [134, 185], bAnkle: [116, 186], bToe: [122, 189],
                fElbow: [160, 154], fWrist: [184, 168],
                bElbow: [154, 154], bWrist: [178, 168],
            },
            'Sit tall · hinge from hips',
            'Exhale into gentle hamstring stretch',
        ),
    },

    // 40. Pigeon Pose
    'pigeon-pose': {
        duration: 3600,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopHold(
            {
                head: [194, 126], neck: [186, 138], sh: [180, 145], waist: [168, 164], hip: [158, 178],
                fKnee: [188, 184], fAnkle: [172, 186], fToe: [166, 189],
                bKnee: [118, 184], bAnkle: [78, 186], bToe: [68, 189],
                fElbow: [194, 166], fWrist: [204, 186],
                bElbow: [188, 166], bWrist: [198, 186],
            },
            {
                head: [204, 140], neck: [194, 149], sh: [186, 154], waist: [172, 168], hip: [158, 178],
                fKnee: [188, 184], fAnkle: [172, 186], fToe: [166, 189],
                bKnee: [118, 184], bAnkle: [78, 186], bToe: [68, 189],
                fElbow: [204, 178], fWrist: [222, 186],
                bElbow: [198, 178], bWrist: [216, 186],
            },
            'Square hips gently over front shin',
            'Relax shoulders · slow exhales',
        ),
    },

    // 41. Cat-Cow
    'cat-cow': {
        duration: 3800,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopRep(
            {
                head: [228, 124], neck: [216, 134], sh: [206, 140], waist: [178, 152], hip: [154, 142],
                fKnee: [154, 184], fAnkle: [118, 186], fToe: [110, 189],
                bKnee: [150, 184], bAnkle: [114, 186], bToe: [106, 189],
                fElbow: [206, 164], fWrist: [206, 188],
                bElbow: [202, 164], bWrist: [202, 188],
            },
            {
                head: [224, 154], neck: [215, 144], sh: [206, 138], waist: [178, 124], hip: [154, 144],
                fKnee: [154, 184], fAnkle: [118, 186], fToe: [110, 189],
                bKnee: [150, 184], bAnkle: [114, 186], bToe: [106, 189],
                fElbow: [206, 164], fWrist: [206, 188],
                bElbow: [202, 164], bWrist: [202, 188],
            },
            'Inhale · Cow (softly arch & lift chest)',
            'Exhale · Cat (round spine high)',
            'Tuck chin · push floor away',
            'Flow smoothly back to Cow',
        ),
    },

    // 42. Child's Pose
    'childs-pose': {
        duration: 3600,
        prop: 'mat',
        equip: 'none',
        prone: true,
        keyframes: loopHold(
            {
                head: [198, 174], neck: [184, 170], sh: [174, 168], waist: [148, 168], hip: [126, 174],
                fKnee: [162, 185], fAnkle: [122, 186], fToe: [112, 189],
                bKnee: [158, 185], bAnkle: [118, 186], bToe: [108, 189],
                fElbow: [204, 184], fWrist: [236, 186],
                bElbow: [200, 184], bWrist: [232, 186],
            },
            {
                head: [200, 176], neck: [186, 172], sh: [176, 170], waist: [148, 170], hip: [126, 175],
                fKnee: [162, 185], fAnkle: [122, 186], fToe: [112, 189],
                bKnee: [158, 185], bAnkle: [118, 186], bToe: [108, 189],
                fElbow: [206, 184], fWrist: [240, 186],
                bElbow: [202, 184], bWrist: [236, 186],
            },
            'Sink hips toward heels · reach long',
            'Breathe deeply into upper back',
        ),
    },

    // 43. Quad Stretch
    'quad-stretch': {
        duration: 3200,
        prop: 'none',
        equip: 'none',
        keyframes: loopHold(
            {
                head: [164, 50], neck: [162, 63], sh: [160, 72], waist: [159, 98], hip: [158, 117],
                fKnee: [163, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [157, 152], bAnkle: [134, 126], bToe: [124, 122],
                fElbow: [152, 98], fWrist: [138, 122],
                bElbow: [165, 98], bWrist: [172, 120],
            },
            {
                head: [164, 49.5], neck: [162, 62.5], sh: [160, 71.5], waist: [159, 97.5], hip: [158, 117],
                fKnee: [163, 152], fAnkle: [162, 187], fToe: [177, 190],
                bKnee: [157, 152], bAnkle: [136, 124], bToe: [126, 120],
                fElbow: [152, 98], fWrist: [139, 121],
                bElbow: [165, 98], bWrist: [172, 120],
            },
            'Keep knees together · stand tall',
            'Gently tuck pelvis · steady breath',
        ),
    },

    // 44. Calf Stretch (Wall)
    'calf-stretch': {
        duration: 3200,
        prop: 'wall',
        equip: 'none',
        keyframes: loopHold(
            {
                head: [148, 66], neck: [150, 79], sh: [152, 86], waist: [160, 110], hip: [168, 126],
                fKnee: [144, 154], fAnkle: [146, 187], fToe: [132, 190],
                bKnee: [192, 156], bAnkle: [216, 187], bToe: [202, 190],
                fElbow: [126, 92], fWrist: [104, 94],
                bElbow: [126, 96], bWrist: [104, 98],
            },
            {
                head: [144, 67], neck: [146, 80], sh: [148, 87], waist: [157, 111], hip: [165, 127],
                fKnee: [140, 154], fAnkle: [146, 187], fToe: [132, 190],
                bKnee: [190, 156], bAnkle: [216, 187], bToe: [202, 190],
                fElbow: [124, 93], fWrist: [104, 94],
                bElbow: [124, 97], bWrist: [104, 98],
            },
            'Back heel pressed flat into floor',
            'Lean gently forward · relax calf',
        ),
    },

    // 45. Figure-4 Glute Stretch
    'figure-four-stretch': {
        duration: 3400,
        prop: 'mat',
        equip: 'none',
        supine: true,
        keyframes: loopHold(
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 183], hip: [161, 184],
                fKnee: [164, 146], fAnkle: [198, 148], fToe: [208, 142],
                bKnee: [184, 154], bAnkle: [168, 148], bToe: [162, 138],
                fElbow: [136, 172], fWrist: [164, 156],
                bElbow: [132, 172], bWrist: [160, 156],
            },
            {
                head: [84, 177], neck: [99, 180], sh: [108, 182], waist: [137, 183], hip: [161, 184],
                fKnee: [158, 144], fAnkle: [192, 146], fToe: [202, 140],
                bKnee: [178, 152], bAnkle: [162, 146], bToe: [156, 136],
                fElbow: [134, 170], fWrist: [158, 154],
                bElbow: [130, 170], bWrist: [154, 154],
            },
            'Cross ankle over opposite knee',
            'Draw thigh gently toward chest',
        ),
    },
};
