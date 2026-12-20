<?php
/**
 * Heading markup (legacy).
 *
 * The title is plain text: new lines become line breaks and the highlighted words sit in a span,
 * so the heading reads as one phrase. With a heading tag, the text above and the title share an
 * <hgroup>, which allows only paragraphs and the heading, so the separator and the description
 * sit outside it. The large text behind sits with them in the head, so it's centred on them. The
 * icon, the separator and the large text behind are decoration, hidden from screen readers. A line
 * beside the title is a border on the head.
 *
 * @package CleanAddons
 *
 * @var array{id: string, title_tag: string, separator: string, separator_position: string, title: string, parts: list<array{0: string, 1: bool}>, is_heading: bool, above: string, description: string, back_text: string, url: string, external: bool, nofollow: bool, icon_html: string, separator_icon_html: string} $view
 */

use CleanAddons\Design\Icons;

defined( 'ABSPATH' ) || exit;

$clad_tag   = $view['title_tag'];
$clad_kses  = Icons::kses();
$clad_lines = static function ( string $text ): string {
	return nl2br( esc_html( $text ), false );
};
$clad_words = '';
foreach ( $view['parts'] as $clad_part ) {
	$clad_words .= $clad_part[1] ? '<span class="clad-heading__hl">' . $clad_lines( $clad_part[0] ) . '</span>' : $clad_lines( $clad_part[0] );
}
if ( '' !== $view['url'] ) {
	$clad_rel   = trim( ( $view['external'] ? 'noopener' : '' ) . ( $view['nofollow'] ? ' nofollow' : '' ) );
	$clad_words = '<a href="' . esc_url( $view['url'] ) . '"' . ( $view['external'] ? ' target="_blank"' : '' ) . ( '' !== $clad_rel ? ' rel="' . esc_attr( $clad_rel ) . '"' : '' ) . '>' . $clad_words . '</a>';
}
$clad_separator = '';
if ( in_array( $view['separator'], array( 'line', 'icon' ), true ) ) {
	$clad_separator = '<span class="clad-heading__sep clad-heading__sep--' . esc_attr( $view['separator'] ) . '" aria-hidden="true">'
		. ( '' !== $view['separator_icon_html'] ? '<span class="clad-heading__sep-icon">' . wp_kses( $view['separator_icon_html'], $clad_kses ) . '</span>' : '' )
		. '</span>';
}
$clad_group = $view['is_heading'] && '' !== $view['above'];
?>
<div class="clad-heading clad-ui<?php echo '' !== $view['back_text'] ? ' clad-heading--back' : ''; ?><?php echo 'side' === $view['separator'] ? ' clad-heading--side' : ''; ?>" id="<?php echo esc_attr( $view['id'] ); ?>">
	<?php
	if ( 'top' === $view['separator_position'] ) {
		echo $clad_separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts.
	}
	?>
	<?php if ( '' !== $view['icon_html'] ) : ?>
		<span class="clad-heading__icon" aria-hidden="true"><?php echo wp_kses( $view['icon_html'], $clad_kses ); ?></span>
	<?php endif; ?>
	<div class="clad-heading__head">
	<?php if ( '' !== $view['back_text'] ) : ?>
		<span class="clad-heading__back" aria-hidden="true"><?php echo esc_html( $view['back_text'] ); ?></span>
	<?php endif; ?>
	<?php if ( $clad_group ) : ?>
		<hgroup class="clad-heading__group">
	<?php endif; ?>
	<?php if ( '' !== $view['above'] ) : ?>
		<p class="clad-heading__above"><?php echo esc_html( $view['above'] ); ?></p>
	<?php endif; ?>
	<<?php echo esc_attr( $clad_tag ); ?> class="clad-heading__title"><?php echo $clad_words; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?></<?php echo esc_attr( $clad_tag ); ?>>
	<?php if ( $clad_group ) : ?>
		</hgroup>
	<?php endif; ?>
	</div>
	<?php
	if ( 'middle' === $view['separator_position'] ) {
		echo $clad_separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts.
	}
	?>
	<?php if ( '' !== $view['description'] ) : ?>
		<div class="clad-heading__text"><?php echo wp_kses_post( wpautop( $view['description'] ) ); ?></div>
	<?php endif; ?>
	<?php
	if ( 'bottom' === $view['separator_position'] ) {
		echo $clad_separator; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts.
	}
	?>
</div>
