import type { SVGAttributes } from "react";

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <img
            src="/images/logo-wecare.svg"
            alt="WeCare Logo"
            className="h-full w-full"
        />
    );
}
