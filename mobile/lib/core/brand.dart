import 'package:material_ui/material_ui.dart';

/// Colours, type, and radii taken from public/assets/css/app.css.
class BrandColors {
  static const orange = Color(0xFFF28C28);
  static const orange2 = Color(0xFFFF9F32);
  static const orangeDeep = Color(0xFFD9771A);
  static const bg = Color(0xFF141414);
  static const bg2 = Color(0xFF171717);
  static const card = Color(0xFF292929);
  static const card2 = Color(0xFF353535);
  static const text = Color(0xFFFFFFFF);
  static const muted = Color(0xFFB8B8B8);
  static const success = Color(0xFF27AE60);
  static const danger = Color(0xFFE74C3C);
  static const ink = Color(0xFF1A1208);
  static const line = Color(0x14FFFFFF);

  static const gradient = LinearGradient(
    begin: Alignment.topCenter,
    end: Alignment.bottomCenter,
    colors: [orange2, orange],
  );
}

class AppTheme {
  static ThemeData dark() {
    const radius = 16.0;
    final border = OutlineInputBorder(
      borderRadius: BorderRadius.circular(radius),
      borderSide: const BorderSide(color: BrandColors.line),
    );
    final base = ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      fontFamily: 'Poppins',
      scaffoldBackgroundColor: BrandColors.bg,
    );
    return base.copyWith(
      colorScheme: const ColorScheme.dark(
        primary: BrandColors.orange,
        secondary: BrandColors.orange2,
        surface: BrandColors.bg,
        error: BrandColors.danger,
        onPrimary: BrandColors.ink,
        onSurface: BrandColors.text,
      ),
      textTheme: base.textTheme.apply(
        fontFamily: 'Poppins',
        bodyColor: BrandColors.text,
        displayColor: BrandColors.text,
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: BrandColors.bg,
        foregroundColor: BrandColors.text,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(
          fontFamily: 'Poppins',
          fontWeight: FontWeight.w700,
          fontSize: 18,
          color: BrandColors.text,
        ),
      ),
      dividerColor: BrandColors.line,
      snackBarTheme: const SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: Color(0xFF1D1D1D),
        contentTextStyle: TextStyle(
          fontFamily: 'Poppins',
          color: BrandColors.text,
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: BrandColors.card,
        labelStyle: const TextStyle(color: BrandColors.muted, fontSize: 14),
        hintStyle: const TextStyle(color: BrandColors.muted),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 16,
          vertical: 14,
        ),
        border: border,
        enabledBorder: border,
        focusedBorder: border.copyWith(
          borderSide: const BorderSide(color: BrandColors.orange),
        ),
        errorBorder: border.copyWith(
          borderSide: const BorderSide(color: BrandColors.danger),
        ),
        focusedErrorBorder: border.copyWith(
          borderSide: const BorderSide(color: BrandColors.danger),
        ),
      ),
    );
  }
}

class PrimaryButton extends StatelessWidget {
  const PrimaryButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.busy = false,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final enabled = onPressed != null && !busy;
    return SizedBox(
      width: double.infinity,
      height: 52,
      child: DecoratedBox(
        decoration: BoxDecoration(
          gradient: enabled ? BrandColors.gradient : null,
          color: enabled ? null : BrandColors.card2,
          borderRadius: BorderRadius.circular(999),
        ),
        child: TextButton(
          onPressed: enabled ? onPressed : null,
          style: TextButton.styleFrom(
            foregroundColor: BrandColors.ink,
            disabledForegroundColor: BrandColors.muted,
            shape: const StadiumBorder(),
          ),
          child: busy
              ? const SizedBox(
                  width: 22,
                  height: 22,
                  child: CircularProgressIndicator(
                    strokeWidth: 2.4,
                    color: BrandColors.ink,
                  ),
                )
              : Text(
                  label,
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 16,
                  ),
                ),
        ),
      ),
    );
  }
}

class GhostButton extends StatelessWidget {
  const GhostButton({super.key, required this.label, required this.onPressed});

  final String label;
  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 48,
      child: OutlinedButton(
        onPressed: onPressed,
        style: OutlinedButton.styleFrom(
          foregroundColor: BrandColors.text,
          side: const BorderSide(color: BrandColors.line),
          shape: const StadiumBorder(),
        ),
        child: Text(label, style: const TextStyle(fontWeight: FontWeight.w700)),
      ),
    );
  }
}

void showFoodieMessage(BuildContext context, String message) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}
