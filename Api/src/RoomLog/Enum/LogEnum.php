<?php

declare(strict_types=1);

namespace Mush\RoomLog\Enum;

use Mush\Action\Enum\ActionEnum;
use Mush\Disease\Enum\SymptomEnum;
use Mush\Game\Enum\VisibilityEnum;
use Mush\Modifier\Enum\ModifierNameEnum;

abstract class LogEnum
{
    public const string AWAKEN = 'awaken';
    public const string DEATH = 'death';
    public const string OBJECT_FELL = 'object_fell';
    public const string SOIL_PREVENTED_OCD = 'soil_prevented_ocd';
    public const string OXY_LOW_USE_CAPSULE = 'oxy_low_use_capsule';
    public const string TREMOR_NO_GRAVITY = 'tremor_no_gravity';
    public const string TREMOR_GRAVITY = 'tremor_gravity';
    public const string ELECTRIC_ARC = 'electric_arc';
    public const string METAL_PLATE = 'metal_plate';
    public const string EQUIPMENT_DESTROYED = 'equipment_destroyed';
    public const string GARDEN_DESTROYED = 'garden_destroyed';
    public const string FORCE_GET_UP = 'force_get_up';
    public const string CONSUME_MUSH = 'consume_mush';
    public const string CONSUME_HUMAN_BECAME_MUSH = 'consume_human_became_mush';
    public const string SOIL_PREVENTED = 'soil_prevented';
    public const string HELP_DISABLED = 'help_disabled';
    public const string CLUMSINESS_PREVENTED = 'clumsiness_prevented';
    public const string DISORDER_APPEAR = 'disorder_appear';
    public const string DISEASE_APPEAR = 'disease_appear';
    public const string DISEASE_CURED = 'disease_cured';
    public const string DISEASE_TREATED = 'disease_treated';
    public const string DISEASE_CURED_DRUG = 'disease_cured_drug';
    public const string DISEASE_TREATED_DRUG = 'disease_treated_drug';
    public const string DISEASE_CURED_PLAYER = 'disease_cured_player';
    public const string DISEASE_TREATED_PLAYER = 'disease_treated_player';
    public const string DISORDER_CURED_PLAYER = 'disorder_cured_player';
    public const string DISORDER_TREATED = 'disorder_treated';
    public const string DISORDER_TREATED_PLAYER = 'disorder_treated_player';
    public const string INJURY_APPEAR = 'injury_appear';
    public const string SURGERY_SUCCESS = 'surgery_success';
    public const string SURGERY_CRITICAL_SUCCESS = 'surgery_critical_success';
    public const string SELF_SURGERY_SUCCESS = 'self_surgery_success';
    public const string SELF_SURGERY_CRITICAL_SUCCESS = 'self_surgery_critical_success';
    public const string TRAUMA_DISEASE = 'trauma_disease';
    public const string DISEASE_OVERRIDDEN = 'disease_overridden';
    public const string HUNTER_DEATH_TURRET = 'hunter_death_turret';
    public const string HUNTER_DEATH_PATROL_SHIP = 'hunter_death_patrol_ship';
    public const string SCRAP_COLLECTED = 'scrap_collected';
    public const string ATTACKED_BY_HUNTER = 'attacked_by_hunter';
    public const string PATROL_DISCHARGE = 'patrol_discharge';
    public const string PATROL_DAMAGE = 'patrol_damage';
    public const string LIQUID_MAP_HELPED = 'liquid_map_helped';
    public const string EXPLORATION_FINISHED = 'exploration_finished';
    public const string ALL_EXPLORATORS_STUCKED = 'all_explorators_stucked';
    public const string ALL_EXPLORATORS_DEAD = 'all_explorators_dead';
    public const string FOUND_ITEM_IN_EXPLORATION = 'found_item_in_exploration';
    public const string DISEASE_BY_ALIEN_FIGHT = 'disease_by_alien_fight';
    public const string DISEASE_BY_ALIEN_TRAVEL = 'disease_by_alien_travel';
    public const string INVERTEBRATE_SHELL_EXPLOSION = 'invertebrate_shell_explosion';
    public const string FUEL_EXPLOSION = 'fuel_explosion';
    public const string LOST_ITEM_IN_EXPLORATION = 'lost_item_in_exploration';
    public const string VISIBILITY = 'visibility';
    public const string SCREAMING = 'screaming';
    public const string WALL_HEAD_BANG = 'wall_head_bang';
    public const string RUN_IN_CIRCLES = 'run_in_circles';
    public const string LOST_ON_PLANET = 'lost_on_planet';
    public const string FITFUL_SLEEP = 'fitful_sleep';
    public const string ANTISOCIAL_MORALE_LOSS = 'antisocial_morale_loss';
    public const string DRONE_ENTERED_ROOM = 'drone_entered_room';
    public const string DRONE_EXITED_ROOM = 'drone_exited_room';
    public const string DRONE_REPAIRED_EQUIPMENT = 'drone_repaired_equipment';
    public const string FRUIT_TRANSPORTED = 'fruit_transported';
    public const string JUKEBOX_PLAYED = 'jukebox_played';
    public const string CREATIVE_WORKED = 'creative_worked';
    public const string CONFIDENT_ACTIONS = 'confident_actions';
    public const string PREMONITION_ACTION = 'premonition_action';
    public const string TABULATRIX_PRINTS = 'tabulatrix_prints';
    public const string OBSERVANT_NOTICED_SOMETHING = 'observant_noticed_something';
    public const string DELOGGED = 'delogged';
    public const string TRAITOR_WORKED = 'traitor_worked';
    public const string TRAITOR_PREVENTED = 'traitor_prevented';
    public const string LEARNED_SKILL = 'learned_skill';
    public const string STRATEGURU_WORKED = 'strateguru_worked';
    public const string DRONE_EXTINGUISHED_FIRE = 'drone_extinguished_fire';
    public const string DRONE_TURBO_WORKED = 'drone_turbo_worked';
    public const string DRONE_TAKEOFF = 'drone_takeoff';
    public const string DRONE_HIT_HUNTER = 'drone_hit_hunter';
    public const string DRONE_KILL_HUNTER = 'drone_kill_hunter';
    public const string DRONE_LAND = 'drone_land';
    public const string AWAKEN_SCHRODINGER = 'awaken_schrodinger';
    public const string CAT_MEOW = 'cat_meow';
    public const string CAT_HISS = 'cat_hiss';
    public const string PET_SHOT_DEAD = 'pet_shot_dead';
    public const string CHICKEN_SHOT_DEAD = 'chicken_shot_dead';
    public const string CHICKEN_SQUAWK = 'chicken_squawk';
    public const string TORTURER_ACTIONS = 'torturer_actions';
    public const string LETHARGY_WORKED = 'lethargy_worked';
    public const string RESEARCH_COMPLETED = 'research_completed';
    public const string MYCO_ALARM_RING = 'myco_alarm_ring';
    public const string GERMAPHOBE_MORALE_LOSS = 'germaphobe_morale_loss';
    public const string AWAKEN_PAVLOV = 'awaken_pavlov';
    public const string DOG_BARK = 'dog_bark';
    public const string DOG_BOTHER_CAT = 'dog_bother_cat';
    public const string NPC_EXITED_ROOM = 'npc_exited_room';
    public const string NPC_ENTERED_ROOM = 'npc_entered_room';
    public const string TRADE_ASSETS_CREATED = 'trade_assets_created';
    public const string FOOD_DESTROYED_BY_NERON = 'food_destroyed_by_neron';
    public const string EXPLORATION_EVENT_PREVIEW = 'exploration_event_preview';
    public const string FOUND_PROTECTIONS = 'found_protections';
    public const string REVISED_KNOWLEDGE = 'revised_knowledge';
    public const string PAVLOV_JOINED_EXPEDITION = 'pavlov_joined_expedition';
    public const string PAVLOV_TRIGGERED_SECTOR_REVISIT = 'pavlov_triggered_sector_revisit';
    public const string PAVLOV_READY_FOR_PLANET = 'pavlov_ready_for_planet';
    public const string PAVLOV_TURBO_WORKED = 'pavlov_turbo_worked';
    public const string SUMMER_EVENT_EXPLORATION_LOG = 'summer_event_exploration_log';
    public const string BABY_SKINNER_SLEEP = 'baby_skinner_sleep';
    public const string BABY_SKINNER_BITE = 'baby_skinner_bite';
    public const string BABY_SKINNER_YELP = 'baby_skinner_yelp';
    public const string BABY_SKINNER_PREVENT_METAL_PLATE = 'baby_skinner_prevent_metal_plate';
    public const string PIRATE_SHIP_FREE_SPORE = 'pirate_ship_free_spore';
    public const string FIRE_LEAVING_ROOM_DAMAGE = 'fire_leaving_room_damage';

    public const string VALUE = 'value';
    public const array MODIFIER_LOG_ENUM = [
        self::VISIBILITY => [
            ModifierNameEnum::DISABLED_MOVE_MODIFIER => VisibilityEnum::PUBLIC,
            ModifierNameEnum::APRON_MODIFIER => VisibilityEnum::PRIVATE,
            ModifierNameEnum::GLOVES_MODIFIER => VisibilityEnum::PRIVATE,
            SymptomEnum::BITING => VisibilityEnum::HIDDEN,
            SymptomEnum::BREAKOUTS => VisibilityEnum::PUBLIC,
            SymptomEnum::CAT_ALLERGY => VisibilityEnum::PUBLIC,
            SymptomEnum::DIRTINESS => VisibilityEnum::HIDDEN,
            SymptomEnum::DROOLING => VisibilityEnum::PUBLIC,
            SymptomEnum::FEAR_OF_CATS => VisibilityEnum::PUBLIC,
            SymptomEnum::FOAMING_MOUTH => VisibilityEnum::PUBLIC,
            SymptomEnum::SNEEZING => VisibilityEnum::PUBLIC,
            SymptomEnum::LOW_ENERGY => VisibilityEnum::PUBLIC,
            SymptomEnum::EMPTY_STOMACH => VisibilityEnum::PUBLIC,
            SymptomEnum::SPORE_ALLERGY_DEADLY => VisibilityEnum::PUBLIC,
            SymptomEnum::PSYCHOTIC_ATTACKS => VisibilityEnum::HIDDEN,
            ModifierNameEnum::LIQUID_MAP_MODIFIER => VisibilityEnum::PUBLIC,
            ModifierNameEnum::FITFUL_SLEEP => VisibilityEnum::PRIVATE,
            ModifierNameEnum::LYING_DOWN_MODIFIER => VisibilityEnum::PRIVATE,
            ModifierNameEnum::SCREAMING => VisibilityEnum::PUBLIC,
            ModifierNameEnum::WALL_HEAD_BANG => VisibilityEnum::PUBLIC,
            ModifierNameEnum::RUN_IN_CIRCLES => VisibilityEnum::PUBLIC,
            ModifierNameEnum::LOST_MODIFIER => VisibilityEnum::PRIVATE,
            ModifierNameEnum::ANTISOCIAL_MODIFIER => VisibilityEnum::PRIVATE,
            ModifierNameEnum::CREATIVE_MODIFIER => VisibilityEnum::PRIVATE,
            ModifierNameEnum::GERMAPHOBE_MODIFIER => VisibilityEnum::PRIVATE,
            ModifierNameEnum::PREVENT_METAL_PLATE_0_7 => VisibilityEnum::PUBLIC,
        ],
        self::VALUE => [
            ModifierNameEnum::DISABLED_MOVE_MODIFIER => self::HELP_DISABLED,
            ModifierNameEnum::APRON_MODIFIER => self::SOIL_PREVENTED,
            ModifierNameEnum::GLOVES_MODIFIER => self::CLUMSINESS_PREVENTED,
            SymptomEnum::BITING => SymptomEnum::BITING,
            SymptomEnum::BREAKOUTS => SymptomEnum::BREAKOUTS,
            SymptomEnum::CAT_ALLERGY => SymptomEnum::CAT_ALLERGY,
            SymptomEnum::DIRTINESS => SymptomEnum::DIRTINESS,
            SymptomEnum::DROOLING => SymptomEnum::DROOLING,
            SymptomEnum::FEAR_OF_CATS => SymptomEnum::FEAR_OF_CATS,
            SymptomEnum::FOAMING_MOUTH => SymptomEnum::FOAMING_MOUTH,
            SymptomEnum::SNEEZING => SymptomEnum::SNEEZING,
            SymptomEnum::LOW_ENERGY => SymptomEnum::LOW_ENERGY,
            SymptomEnum::EMPTY_STOMACH => SymptomEnum::EMPTY_STOMACH,
            SymptomEnum::SPORE_ALLERGY_DEADLY => SymptomEnum::SPORE_ALLERGY_DEADLY,
            SymptomEnum::PSYCHOTIC_ATTACKS => SymptomEnum::PSYCHOTIC_ATTACKS,
            ModifierNameEnum::LIQUID_MAP_MODIFIER => self::LIQUID_MAP_HELPED,
            ModifierNameEnum::FITFUL_SLEEP => self::FITFUL_SLEEP,
            ModifierNameEnum::SCREAMING => self::SCREAMING,
            ModifierNameEnum::WALL_HEAD_BANG => self::WALL_HEAD_BANG,
            ModifierNameEnum::RUN_IN_CIRCLES => self::RUN_IN_CIRCLES,
            ModifierNameEnum::LOST_MODIFIER => self::LOST_ON_PLANET,
            ModifierNameEnum::ANTISOCIAL_MODIFIER => self::ANTISOCIAL_MORALE_LOSS,
            ModifierNameEnum::CREATIVE_MODIFIER => self::CREATIVE_WORKED,
            ModifierNameEnum::GERMAPHOBE_MODIFIER => self::GERMAPHOBE_MORALE_LOSS,
            ModifierNameEnum::PREVENT_METAL_PLATE_0_7 => self::BABY_SKINNER_PREVENT_METAL_PLATE,
        ],
    ];

    public const array HUNTER_DEATH_LOG_ENUM = [
        ActionEnum::SHOOT_HUNTER->value => self::HUNTER_DEATH_TURRET,
        ActionEnum::SHOOT_RANDOM_HUNTER->value => self::HUNTER_DEATH_TURRET,
        ActionEnum::SHOOT_HUNTER_PATROL_SHIP->value => self::HUNTER_DEATH_PATROL_SHIP,
        ActionEnum::SHOOT_RANDOM_HUNTER_PATROL_SHIP->value => self::HUNTER_DEATH_PATROL_SHIP,
    ];

    public static function getSurgeryLogs(): array
    {
        return [
            self::SURGERY_CRITICAL_SUCCESS,
            self::SURGERY_SUCCESS,
            self::SELF_SURGERY_CRITICAL_SUCCESS,
            self::SELF_SURGERY_SUCCESS,
        ];
    }
}
