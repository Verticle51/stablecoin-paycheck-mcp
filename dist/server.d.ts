import { Paycheck } from "./client.js";
type Json = Record<string, unknown>;
interface Tool {
    name: string;
    title: string;
    description: string;
    inputSchema: Json;
    run: (pc: Paycheck, args: Json) => Promise<unknown>;
}
export declare const TOOLS: Tool[];
export declare function handle(msg: Json, pc: Paycheck): Promise<Json | null>;
/** Run the stdio server until stdin closes. */
export declare function serve(pc?: Paycheck): void;
export {};
