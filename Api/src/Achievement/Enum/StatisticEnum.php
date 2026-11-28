<?php

declare(strict_types=1);

namespace Mush\Achievement\Enum;

use Mush\Game\Enum\CharacterEnum;

enum StatisticEnum: string
{
    // Must be given manually
    case CONTRIBUTIONS = 'contributions';
    case FORTYTWO_MANDATE = 'fortytwo_mandate';

    // normal stats
    case CAT_CUDDLED = 'cat_cuddled';
    case COFFEE_TAKEN = 'coffee_taken';
    case COOKED_TAKEN = 'cooked_taken';
    case DOOR_REPAIRED = 'door_repaired';
    case EXPLO_FEED = 'explo_feed';
    case EXPLORER = 'explorer';
    case BACK_TO_ROOT = 'back_to_root';
    case CAMERA_INSTALLED = 'camera_installed';
    case ARTEFACT_COLL = 'artefact_coll';
    case EXTINGUISH_FIRE = 'extinguish_fire';
    case GAGGED = 'gagged';
    case GIVE_MISSION = 'give_mission';
    case NEW_PLANTS = 'new_plants';
    case GAME_WITHOUT_SLEEP = 'game_without_sleep';
    case PLANET_SCANNED = 'planet_scanned';
    case SIGNAL_EQUIP = 'signal_equip';
    case SIGNAL_FIRE = 'signal_fire';
    case SUCCEEDED_INSPECTION = 'succeeded_inspection';
    case HAS_MUSHED = 'has_mushed';
    case MUSHED = 'mushed';
    case ANDIE = 'andie';
    case CHUN = 'chun';
    case KUAN_TI = 'kuan_ti';
    case CHAO = 'chao';
    case ELEESHA = 'eleesha';
    case FINOLA = 'finola';
    case FRIEDA = 'frieda';
    case HUA = 'hua';
    case JANICE = 'janice';
    case JIN_SU = 'jin_su';
    case IAN = 'ian';
    case STEPHEN = 'stephen';
    case DEREK = 'derek';
    case GIOELE = 'gioele';
    case DAILY_ORDER = 'daily_order';
    case PAOLA = 'paola';
    case RALUCA = 'raluca';
    case ROLAND = 'roland';
    case TERRENCE = 'terrence';
    case EDEN = 'eden';
    case MUSH_CYCLES = 'mush_cycles';
    case EDEN_CONTAMINATED = 'eden_contaminated';
    case MAGE_BOOK_LEARNED = 'mage_book_learned';
    case NATAMIST = 'natamist';
    case POLITICIAN = 'politician';
    case HUNTER_DOWN = 'hunter_down';
    case LIKES = 'likes';
    case SURGEON = 'surgeon';
    case BUTCHER = 'butcher';
    case COMMUNICATION_EXPERT = 'communication_expert';
    case DAY_5_REACHED = 'day_5_reached';
    case DAY_10_REACHED = 'day_10_reached';
    case DAY_15_REACHED = 'day_15_reached';
    case DAY_20_REACHED = 'day_20_reached';
    case DAY_30_REACHED = 'day_30_reached';
    case MUSH_GENOME = 'mush_genome';
    case REBELS = 'rebels';
    case PILGRED_IS_BACK = 'pilgred_is_back';
    case COFFEE_MAN = 'coffee_man';
    case RATION_TAKEN = 'ration_taken';
    case DAY_MAX = 'day_max';
    case PROJECT_COMPLETE = 'project_complete';
    case RESEARCH_COMPLETE = 'research_complete';
    case DRUGS_TAKEN = 'drugs_taken';
    case KIVANC_CONTACTED = 'kivanc_contacted';
    case NILS_CONTACTED = 'nils_contacted';
    case ARTEFACT_SPECIALIST = 'artefact_specialist';
    case TEAM_ALL_REBELS = 'team_all_rebels';
    case TEAM_REBELS = 'team_rebels';
    case PLASMA_SHIELD = 'plasma_shield';
    case GRENADIER = 'grenadier';
    case FROZEN_TAKEN = 'frozen_taken';
    case KIND_PERSON = 'kind_person';
    case DISEASE_CONTRACTED = 'disease_contracted';
    case SHRINKER = 'shrinker';
    case PHYSICIAN = 'physician'; // deprecated
    case MANKAROG_DOWN = 'mankarog_down';
    case MUSH_KILLED = 'mush_killed';
    case TEAM_MUSH_KILLED = 'team_mush_killed';
    case PROJECT_TEAM = 'project_team';
    case RESEARCH_TEAM = 'research_team';
    case TAGS_COMPLETE = 'tags_complete';
    case LAST_MEMBER = 'last_member';
    case COMMANDER_SHOULD_GO_LAST = 'commander_should_go_last';
    case TRIUMPH = 'triumph';
    case VENERIAN_DISEASE = 'venerian_disease';
    case EDEN_BIODIVERSITY = 'eden_biodiversity';
    case EDEN_FAUNA = 'eden_fauna';
    case TREASURE_OPENED = 'treasure_opened';
    case NULL = '';

    public static function fromOrNull(string $value): self
    {
        return self::tryFrom($value) ?? self::NULL;
    }

    public static function fromDaedalusDay(int $day): self
    {
        return match ($day) {
            5 => self::DAY_5_REACHED,
            10 => self::DAY_10_REACHED,
            15 => self::DAY_15_REACHED,
            20 => self::DAY_20_REACHED,
            30 => self::DAY_30_REACHED,
            default => self::NULL,
        };
    }

    public static function getCyclesStatFromCharacterName(string $character): self
    {
        return $character === CharacterEnum::MUSH ? self::MUSH_CYCLES : self::fromOrNull($character);
    }
}
