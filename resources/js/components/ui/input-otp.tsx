import { OTPInput, OTPInputContext, REGEXP_ONLY_DIGITS } from "input-otp"
import { Minus } from "lucide-react"
import * as React from "react"

import { cn } from "@/lib/utils"

/**
 * Clean up pasted text so a code copied from an email or an authenticator
 * ("123 456", "123-456", "Your code: 123456\n") still fills the boxes.
 * Without this, input-otp rejects any paste that does not match `pattern`.
 */
function cleanPastedCode(pattern: string | undefined) {
  return (pasted: string): string =>
    pattern === REGEXP_ONLY_DIGITS
      ? pasted.replace(/\D/g, "")
      : pasted.replace(/[\s-]/g, "")
}

const InputOTP = React.forwardRef<
  React.ElementRef<typeof OTPInput>,
  React.ComponentPropsWithoutRef<typeof OTPInput>
>(
  (
    { className, containerClassName, pasteTransformer, onPasteCapture, ...props },
    ref
  ) => {
    const transform = pasteTransformer ?? cleanPastedCode(props.pattern)

    return (
      <OTPInput
        ref={ref}
        containerClassName={cn(
          "flex items-center gap-2 has-[:disabled]:opacity-50",
          containerClassName
        )}
        className={cn("disabled:cursor-not-allowed", className)}
        pasteTransformer={transform}
        onPasteCapture={(event) => {
          // A paste that holds a whole code replaces what is already typed,
          // instead of being spliced in at the caret.
          const pasted = transform(event.clipboardData.getData("text/plain"))
          if (pasted.length >= props.maxLength) {
            const input = event.currentTarget
            input.setSelectionRange(0, input.value.length)
          }
          onPasteCapture?.(event)
        }}
        {...props}
      />
    )
  }
)
InputOTP.displayName = "InputOTP"

const InputOTPGroup = React.forwardRef<
  React.ElementRef<"div">,
  React.ComponentPropsWithoutRef<"div">
>(({ className, ...props }, ref) => (
  <div
    ref={ref}
    className={cn("flex items-center gap-2", className)}
    {...props}
  />
))
InputOTPGroup.displayName = "InputOTPGroup"

const InputOTPSlot = React.forwardRef<
  React.ElementRef<"div">,
  React.ComponentPropsWithoutRef<"div"> & { index: number }
>(({ index, className, ...props }, ref) => {
  const inputOTPContext = React.useContext(OTPInputContext)
  const { char, hasFakeCaret, isActive } = inputOTPContext.slots[index]

  return (
    <div
      ref={ref}
      className={cn(
        "relative flex h-12 w-10 items-center justify-center rounded-md border border-input bg-background text-lg font-semibold tabular-nums shadow-xs transition-all sm:w-11",
        char && "border-foreground/30",
        isActive && "z-10 border-brand ring-3 ring-ring/30",
        className
      )}
      {...props}
    >
      {char}
      {hasFakeCaret && (
        <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
          <div className="h-5 w-px animate-caret-blink bg-foreground duration-1000" />
        </div>
      )}
    </div>
  )
})
InputOTPSlot.displayName = "InputOTPSlot"

const InputOTPSeparator = React.forwardRef<
  React.ElementRef<"div">,
  React.ComponentPropsWithoutRef<"div">
>(({ ...props }, ref) => (
  <div ref={ref} role="separator" {...props}>
    <Minus />
  </div>
))
InputOTPSeparator.displayName = "InputOTPSeparator"

export { InputOTP, InputOTPGroup, InputOTPSlot, InputOTPSeparator }
