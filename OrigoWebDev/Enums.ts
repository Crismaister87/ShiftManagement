
namespace Enums {

    export enum Role {
        User = 0,
        Manager = 1,
        Administrator = 3
    }

    export enum Contract {
        FullTime,
        PartTime
    }

    export const Roles = new Map<Role, string>([
        [Role.Administrator, "Administrator"],
        [Role.Manager, "Manager"],
        [Role.User, "User"]]);

    export const Contracts = new Map<Contract, string>([
        [Contract.FullTime, "Full Time"],
        [Contract.PartTime, "Part Time"]]);

    export const HolidayTypesText = new Map<string, string>([
        ["R", "Recuperare"],
        ["D", "Deplasare"],
        ["CO", "Concediu Odihna"],
        ["CM", "Concediu Medical"],
        ["CE", " Eveniment"],
        ["CFPMOT", "Concediu Fara Plata"],
        ["CFPN", "Ansenta Nemotivata"],
        ["CIC", "Concediu Ingrijire Copil"]]);
}