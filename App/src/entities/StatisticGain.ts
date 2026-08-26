import {StatisticStrategyEnum} from "@/features/achievements/enum";

export type StatisticGain = {
    key: string;
    name: string;
    description: string;
    isRare: boolean;
    strategy: StatisticStrategyEnum;
    existing: integer;
    count: integer;
};
