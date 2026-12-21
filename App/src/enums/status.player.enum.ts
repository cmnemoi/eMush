import { getImgUrl } from '../utils/getImgUrl';

export enum StatusPlayerNameEnum {
    STARVING = "starving",
    STARVING_WARNING = "starving_warning",
    BURDENED = "burdened",
    DISABLED = "disabled",
    FULL_STOMACH = "full_stomach",
    IMMUNIZED = "immunized",
    LYING_DOWN = "lying_down",
    DIRTY = "dirty",
    MUSH = "mush",
    PACIFIST = "pacifist",
    DEMORALIZED = "demoralized",
    SUICIDAL = "suicidal",
    SPORES = "spores",
    ANTISOCIAL = "antisocial",
    FIRST_TIME = "first_time",
    PREGNANT = "pregnant",
    GAGGED = "gagged",
    FOCUSED = "focused",
    STUCK_IN_THE_SHIP = "stuck_in_the_ship",
    CONCEPTOR = "conceptor",
    PILOT = "pilot",
    SHOOTER = "shooter",
    TECHNICIAN = "technician",
    LOST = "lost",
    BERZERK = "berzerk",
    INACTIVE = "inactive",
    HIGHLY_INACTIVE = "highly_inactive",
    GUARDIAN = "guardian",
    GENIUS_IDEA = "genius_idea",
    PARIAH = "pariah",
    ANTIQUE_PERFUME_IMMUNIZED = "antique_perfume_immunized",
    ILL = 'ill',
    INJURY = 'injury',
    DISORDER = 'disorder',
    GERMAPHOBE = 'germaphobe',
    HYPERACTIVE = 'hyperactive',
    BRAINSYNC = 'brainsync',
    BEGINNER = 'beginner',
    IS_ANONYMOUS = 'is_anonymous',
    MANKIND_ONLY_HOPE_STATUS = 'mankind_only_hope_status',
    SPORE_SUCKER_USED = 'spore_sucker_used',
    PROTECTED_BY_PET = 'protected_by_pet',
    CAT_OWNER = 'cat_owner',
    HEALTHY_FOOD = 'healthy_food',
};

export const statusPlayerEnum: {[index: string]: {icon: string}} = {
    [StatusPlayerNameEnum.STARVING]: {
        'icon': getImgUrl('status/starving.png')
    },
    [StatusPlayerNameEnum.STARVING_WARNING]: {
        'icon': getImgUrl('status/starving.png')
    },
    [StatusPlayerNameEnum.FIRST_TIME]: {
        'icon': getImgUrl('status/first_time.png')
    },
    [StatusPlayerNameEnum.BURDENED]: {
        'icon': getImgUrl('status/heavy.png')
    },
    [StatusPlayerNameEnum.DISABLED]: {
        'icon': getImgUrl('status/disabled.png')
    },
    [StatusPlayerNameEnum.FULL_STOMACH]: {
        'icon': getImgUrl('status/belly_full.png')
    },
    [StatusPlayerNameEnum.IMMUNIZED]: {
        'icon': getImgUrl('status/immune.png')
    },
    [StatusPlayerNameEnum.LYING_DOWN]: {
        'icon': getImgUrl('status/laid.png')
    },
    [StatusPlayerNameEnum.DIRTY]: {
        'icon': getImgUrl('status/stinky.png')
    },
    [StatusPlayerNameEnum.MUSH]: {
        'icon': getImgUrl('status/mush.png')
    },
    [StatusPlayerNameEnum.PACIFIST]: {
        'icon': getImgUrl('status/pacifist.png')
    },
    [StatusPlayerNameEnum.DEMORALIZED]: {
        'icon': getImgUrl('status/demoralized.png')
    },
    [StatusPlayerNameEnum.SUICIDAL]: {
        'icon': getImgUrl('status/suicidal.png')
    },
    [StatusPlayerNameEnum.SPORES]: {
        'icon': getImgUrl('status/spore.png')
    },
    [StatusPlayerNameEnum.ANTISOCIAL]: {
        'icon': getImgUrl('status/unsociable.png')
    },
    [StatusPlayerNameEnum.PREGNANT]: {
        'icon': getImgUrl('status/pregnant.png')
    },
    [StatusPlayerNameEnum.GAGGED]: {
        'icon': getImgUrl('status/gagged.png')
    },
    [StatusPlayerNameEnum.FOCUSED]: {
        'icon': getImgUrl('status/moduling.png')
    },
    [StatusPlayerNameEnum.STUCK_IN_THE_SHIP]: {
        'icon': getImgUrl('status/stuck_in_ship.png')
    },
    [StatusPlayerNameEnum.CONCEPTOR]: {
        'icon': getImgUrl('skills/human/conceptor.png')
    },
    [StatusPlayerNameEnum.PILOT]: {
        'icon': getImgUrl('skills/human/pilot.png')
    },
    [StatusPlayerNameEnum.SHOOTER]: {
        'icon': getImgUrl('skills/human/gunman.png')
    },
    [StatusPlayerNameEnum.TECHNICIAN]: {
        'icon': getImgUrl('skills/human/engineer.png')
    },
    [StatusPlayerNameEnum.LOST]: {
        'icon': getImgUrl('status/lost_on_planet.png')
    },
    [StatusPlayerNameEnum.BERZERK]: {
        'icon': getImgUrl('status/berzerk.png')
    },
    [StatusPlayerNameEnum.INACTIVE]: {
        'icon': getImgUrl('status/sleepy.png')
    },
    [StatusPlayerNameEnum.HIGHLY_INACTIVE]: {
        'icon': getImgUrl('status/highly_inactive.png')
    },
    [StatusPlayerNameEnum.GUARDIAN]: {
        'icon': getImgUrl('status/guardian.png')
    },
    [StatusPlayerNameEnum.GENIUS_IDEA]: {
        'icon': getImgUrl('status/genius_idea.png')
    },
    [StatusPlayerNameEnum.PARIAH]: {
        'icon': getImgUrl('status/hammer.png')
    },
    [StatusPlayerNameEnum.ANTIQUE_PERFUME_IMMUNIZED]: {
        'icon': getImgUrl('status/immune.png')
    },
    [StatusPlayerNameEnum.ILL]: {
        'icon': getImgUrl('status/disease.png')
    },
    [StatusPlayerNameEnum.INJURY]: {
        'icon': getImgUrl('status/injury.png')
    },
    [StatusPlayerNameEnum.DISORDER]: {
        'icon': getImgUrl('status/disorder.png')
    },
    [StatusPlayerNameEnum.GERMAPHOBE]: {
        'icon': getImgUrl('status/germaphobic.png')
    },
    [StatusPlayerNameEnum.HYPERACTIVE]: {
        'icon': getImgUrl('status/hyperactive.png')
    },
    [StatusPlayerNameEnum.BRAINSYNC]: {
        'icon': getImgUrl('status/thinklinked.png')
    },
    [StatusPlayerNameEnum.BEGINNER]: {
        'icon': getImgUrl('status/beginner.png')
    },
    [StatusPlayerNameEnum.IS_ANONYMOUS]: {
        'icon': getImgUrl('status/is_anonymous.png')
    },
    [StatusPlayerNameEnum.HEALTHY_FOOD]: {
        'icon': getImgUrl('status/healthy_food.png')
    },
    [StatusPlayerNameEnum.MANKIND_ONLY_HOPE_STATUS]: {
        'icon': getImgUrl('ui_icons/beta_icon_small.png')
    },
    [StatusPlayerNameEnum.SPORE_SUCKER_USED]: {
        'icon': getImgUrl('status/injury_spore_sucker.png')
    },
    [StatusPlayerNameEnum.PROTECTED_BY_PET]: {
        'icon': getImgUrl('status/she_protec.png')
    },
    [StatusPlayerNameEnum.CAT_OWNER]: {
        'icon': getImgUrl('char/body/cat.png')
    },
};
